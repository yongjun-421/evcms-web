<?php

namespace App\Services\Trip;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class GoogleRoadRouting
{
    public const ENDPOINT = 'https://routes.googleapis.com/directions/v2:computeRoutes';
    private const FIELDS = 'routes.distanceMeters,routes.duration,routes.polyline.encodedPolyline,'
        .'routes.legs.distanceMeters,routes.legs.duration,routes.legs.startLocation,routes.legs.endLocation,'
        .'routes.legs.steps.distanceMeters,routes.legs.steps.staticDuration,'
        .'routes.legs.steps.startLocation,routes.legs.steps.navigationInstruction,fallbackInfo';

    public function route(array $points, int $radius = 1000, ?int $originRadius = null): array
    {
        $key = config('trip_routing.google_api_key');
        if (!is_string($key) || trim($key) === '') {
            throw new RuntimeException('Google Routes is not configured on the server.');
        }
        $waypoints = array_map(fn ($p) => ['location' => ['latLng' => [
            'latitude' => (float) $p['lat'], 'longitude' => (float) $p['lng'],
        ]]], $points);
        try {
            // Request-time departure uses current traffic. Do not persist or cache Google directions.
            $response = Http::acceptJson()->withoutRedirecting()->withHeaders([
                'X-Goog-Api-Key' => $key, 'X-Goog-FieldMask' => self::FIELDS,
            ])->connectTimeout(4)->timeout(12)->post(self::ENDPOINT, [
                'origin' => $waypoints[0], 'destination' => $waypoints[count($waypoints) - 1],
                'intermediates' => array_slice($waypoints, 1, -1),
                'travelMode' => 'DRIVE', 'routingPreference' => 'TRAFFIC_AWARE_OPTIMAL',
                'polylineQuality' => 'HIGH_QUALITY', 'polylineEncoding' => 'ENCODED_POLYLINE',
                'computeAlternativeRoutes' => false, 'languageCode' => 'en', 'units' => 'METRIC',
            ]);
        } catch (ConnectionException) {
            // Do not propagate request headers or upstream errors containing credentials.
            throw new RuntimeException('Google Routes could not be reached. Please try again.');
        }
        if (!$response->successful()) {
            throw new RuntimeException('Google Routes is temporarily unavailable. Check the server API configuration.');
        }
        $body = $response->json();
        if (is_array($body) && (!array_key_exists('routes', $body) || $body['routes'] === [])) {
            throw ValidationException::withMessages(['route' => 'No driving route was found near these locations. Try more specific road addresses.']);
        }
        // Google can fall back to a traffic-unaware result. Never describe that as traffic-aware.
        if (($body['fallbackInfo']['routingMode'] ?? '') === 'FALLBACK_TRAFFIC_UNAWARE') {
            throw new RuntimeException('Traffic-aware directions are temporarily unavailable. Please try again.');
        }
        $raw = $body['routes'][0] ?? null;
        if (!is_array($raw) || !is_string($raw['polyline']['encodedPolyline'] ?? null)
            || $raw['polyline']['encodedPolyline'] === '' || strlen($raw['polyline']['encodedPolyline']) > 500000
            || !$this->number($raw['distanceMeters'] ?? null) || $raw['distanceMeters'] <= 0
            || ($duration = $this->seconds($raw['duration'] ?? null)) === null || $duration <= 0
            || !is_array($raw['legs'] ?? null) || count($raw['legs']) !== count($points) - 1) {
            throw new RuntimeException('Google Routes returned incomplete directions.');
        }
        $legs = [];
        foreach ($raw['legs'] as $index => $leg) {
            if (!is_array($leg) || !$this->number($leg['distanceMeters'] ?? null)
                || ($time = $this->seconds($leg['duration'] ?? null)) === null
                || !$this->near($leg['startLocation'] ?? null, $points[$index], $index === 0 ? ($originRadius ?? $radius) : $radius)
                || !$this->near($leg['endLocation'] ?? null, $points[$index + 1], $radius)) {
                throw new RuntimeException('Google Routes returned a route too far from your selected locations.');
            }
            $legs[] = ['distance' => $leg['distanceMeters'], 'duration' => $time,
                'steps' => $this->steps($leg, $time)];
        }
        $legDistance = array_sum(array_column($legs, 'distance'));
        $legDuration = array_sum(array_column($legs, 'duration'));
        // Google rounds route/leg metrics independently. Reconcile small differences
        // before the app validates guidance, keeping the route's traffic ETA authoritative.
        if ($legDistance <= 0 || $legDuration <= 0
            || abs($legDistance - $raw['distanceMeters']) > max(5, $raw['distanceMeters'] * 0.001)
            || abs($legDuration - $duration) > max(3, $duration * 0.001)) {
            \Illuminate\Support\Facades\Log::warning('Google route metric mismatch', [
                'route_distance' => $raw['distanceMeters'], 'leg_distance' => array_sum(array_column($legs, 'distance')),
                'route_seconds' => $duration, 'leg_seconds' => array_sum(array_column($legs, 'duration')),
            ]);
            throw new RuntimeException('Google Routes returned inconsistent directions.');
        }
        foreach ($legs as &$leg) {
            $distanceScale = $raw['distanceMeters'] / $legDistance;
            $timeScale = $duration / $legDuration;
            $leg['distance'] *= $distanceScale;
            $leg['duration'] *= $timeScale;
            foreach ($leg['steps'] as &$step) {
                $step['distance'] *= $distanceScale;
                $step['duration'] *= $timeScale;
            }
            unset($step);
        }
        unset($leg);
        return ['geometry' => $raw['polyline']['encodedPolyline'], 'distance' => $raw['distanceMeters'],
            'duration' => $duration, 'legs' => $legs, 'provider' => 'Google Routes'];
    }

    private function steps(array $leg, float $trafficSeconds): array
    {
        if (!is_array($leg['steps'] ?? null) || !$leg['steps'] || count($leg['steps']) > 4998) return [];
        $steps = [];
        foreach ($leg['steps'] as $step) {
            if (!is_array($step) || !$this->number($step['distanceMeters'] ?? 0)
                || ($time = $this->seconds($step['staticDuration'] ?? '0s')) === null
                || ($point = $this->point($step['startLocation'] ?? null)) === null
                || !is_string($step['navigationInstruction']['maneuver'] ?? null)
                || !is_string($step['navigationInstruction']['instructions'] ?? null)
                || trim($step['navigationInstruction']['instructions']) === '') return [];
            [$type, $modifier] = $this->maneuver($step['navigationInstruction']['maneuver']);
            $steps[] = ['distance' => $step['distanceMeters'] ?? 0, 'duration' => $time, 'name' => '',
                'instruction' => mb_substr($step['navigationInstruction']['instructions'], 0, 2000),
                'maneuver' => ['type' => $type, 'modifier' => $modifier, 'location' => $point]];
        }
        $distance = array_sum(array_column($steps, 'distance'));
        if (abs($distance - $leg['distanceMeters']) > max(2, count($steps))) return [];
        // Step durations exclude traffic; distribute the traffic-aware leg time proportionally.
        // This preserves Google's leg/route ETA without inventing per-road traffic measurements.
        $static = array_sum(array_column($steps, 'duration'));
        foreach ($steps as &$step) {
            $weight = $static > 0 ? $step['duration'] / $static
                : ($leg['distanceMeters'] > 0 ? $step['distance'] / $leg['distanceMeters'] : 1 / count($steps));
            $step['duration'] = $trafficSeconds * $weight;
            if ($distance > 0) $step['distance'] *= $leg['distanceMeters'] / $distance;
        }
        unset($step);
        if ($steps[0]['maneuver']['type'] !== 'depart') {
            array_unshift($steps, ['distance' => 0, 'duration' => 0, 'name' => '',
                'maneuver' => ['type' => 'depart', 'location' => $this->point($leg['startLocation'])]]);
        }
        // Driving steps often end with the final road, rather than a DESTINATION maneuver.
        if (end($steps)['maneuver']['type'] !== 'arrive') {
            $steps[] = ['distance' => 0, 'duration' => 0, 'name' => '',
                'maneuver' => ['type' => 'arrive', 'location' => $this->point($leg['endLocation'])]];
        }
        return $steps;
    }

    private function maneuver(string $value): array
    {
        $modifier = str_contains($value, 'LEFT') ? 'left' : (str_contains($value, 'RIGHT') ? 'right' : 'straight');
        if (str_contains($value, 'UTURN')) return ['turn', 'uturn'];
        if (str_starts_with($value, 'ROUNDABOUT')) return ['roundabout', $modifier];
        if (str_starts_with($value, 'RAMP')) return ['on ramp', $modifier];
        if (str_starts_with($value, 'FORK')) return ['fork', $modifier];
        if (str_starts_with($value, 'MERGE')) return ['merge', $modifier];
        if (str_contains($value, 'SHARP')) $modifier = 'sharp '.$modifier;
        elseif (str_contains($value, 'SLIGHT')) $modifier = 'slight '.$modifier;
        return [match ($value) { 'DEPART' => 'depart', 'DESTINATION' => 'arrive',
            'STRAIGHT', 'NAME_CHANGE' => 'continue', default => 'turn' }, $modifier];
    }

    private function point(mixed $location): ?array
    {
        $lat = $location['latLng']['latitude'] ?? null;
        $lng = $location['latLng']['longitude'] ?? null;
        return (is_int($lat) || is_float($lat)) && (is_int($lng) || is_float($lng))
            && is_finite((float) $lat) && is_finite((float) $lng) && abs($lat) <= 90 && abs($lng) <= 180
            ? [(float) $lng, (float) $lat] : null;
    }

    private function near(mixed $location, array $point, int $radius): bool
    {
        $end = $this->point($location);
        if (!$end) return false;
        $h = sin(deg2rad($end[1] - $point['lat']) / 2) ** 2
            + cos(deg2rad($point['lat'])) * cos(deg2rad($end[1])) * sin(deg2rad($end[0] - $point['lng']) / 2) ** 2;
        return 12742000 * asin(sqrt(max(0, min(1, $h)))) <= $radius;
    }

    private function seconds(mixed $value): ?float
    {
        return is_string($value) && preg_match('/^([0-9]+(?:\.[0-9]{1,9})?)s$/D', $value, $match)
            && is_finite($time = (float) $match[1]) ? $time : null;
    }

    private function number(mixed $value): bool
    {
        return (is_int($value) || is_float($value)) && is_finite((float) $value) && $value >= 0;
    }
}
