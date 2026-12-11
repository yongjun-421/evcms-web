<?php

namespace App\Services\Trip;

use App\Models\Member;
use App\Models\Vehicle;
use App\Services\ChargingCostEstimator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class TripPlanner
{
    public function __construct(private RoadRouting $routing, private TripChargerCatalog $catalog, private ChargingCostEstimator $estimator,
        private TripCatalogRefresh $refresh) {}

    public function plan(Member $member, array $data): array
    {
        $vehicle = Vehicle::with('model')->where('member_id', $member->id)->find($data['vehicle_id']);
        if (!$vehicle) throw ValidationException::withMessages(['vehicle_id' => 'The selected vehicle is unavailable.']);
        $capacity = (float) $vehicle->model?->battery_capacity;
        if (!is_finite($capacity) || $capacity <= 0) {
            throw ValidationException::withMessages(['vehicle_id' => 'This vehicle has no valid battery capacity. Select another vehicle.']);
        }
        $start = ['lat' => (float) $data['start_lat'], 'lng' => (float) $data['start_lng']];
        $end = ['lat' => (float) $data['end_lat'], 'lng' => (float) $data['end_lng']];
        $consumption = (float) config('trip_routing.consumption_kwh_per_km');
        $reserve = $capacity * config('trip_routing.reserve_percent') / 100;
        $initial = $capacity * $data['current_soc'] / 100;
        $target = $capacity * $data['target_soc'] / 100;
        $standard = $data['connector_standard'] ?? null;
        if ($standard && !in_array($standard, $this->catalog->compatibleStandards($vehicle->model->connector_type ?? ''), true)) {
            throw ValidationException::withMessages(['connector_standard' => 'This charger type is not compatible with your selected vehicle. Choose another type or vehicle.']);
        }
        if (!empty($data['destination_charger'])) $this->refresh->forTrip($data);
        $destination = null;
        if (!empty($data['destination_charger'])) {
            $reference = $data['destination_charger'];
            $destination = collect($this->catalog->candidates($vehicle->model->connector_type ?? '', true))->first(fn ($c) =>
                $c['source'] === $reference['source'] && (string) ($c[$reference['source'] === 'local' ? 'station_id' : 'location_id'] ?? '') === $reference['id']
                && (!$standard || ($c['standard'] ?? null) === $standard)
                && (!isset($data['destination_connector_id']) || ($c['connector_id'] ?? null) === $data['destination_connector_id']));
            if (!$destination) throw ValidationException::withMessages(['destination_charger' => 'This station has no matching connector for your vehicle. Choose another charger or vehicle.']);
            // The catalog owns the destination coordinates, connector power and prices.
            $end = ['lat' => $destination['lat'], 'lng' => $destination['lng'], 'name' => $destination['name'], 'charger' => $reference];
        }
        $nearby = $destination && ($data['use_current_location'] ?? false) && $this->distance($start, $end) <= 0.04;
        $direct = $nearby ? ['distance' => 0, 'duration' => 0, 'geometry' => '', 'legs' => []] : $this->routing->route([$start, $end]);
        $energy = $direct['distance'] / 1000 * $consumption;
        if ($nearby || $initial - $energy + 0.00000001 >= $reserve) {
            $arrival = ($initial - $energy) / $capacity * 100;
            $estimates = $destination ? [$this->charging($destination, $capacity, $arrival, (float) $data['target_soc'], $direct['duration'], (float) $data['current_soc'])] : [];
            return [...$this->result($direct, $start, $end, null, $arrival, $this->summary($capacity, $data, $estimates)), 'arrivalOnly' => (bool) $nearby];
        }
        $this->refresh->forTrip([]);
        $availableKm = max(0, ($initial - $reserve) / $consumption);
        $targetKm = max(0, ($target - $reserve) / $consumption);
        $candidates = collect($this->catalog->candidates($vehicle->model->connector_type ?? ''))
            ->filter(fn ($c) => !$standard || ($c['standard'] ?? null) === $standard)
            ->filter(fn ($c) => $this->distance($start, $c) <= $availableKm && $this->distance($c, $end) <= $targetKm)
            ->sortBy(fn ($c) => $this->distance($start, $c) + $this->distance($c, $end))
            ->unique(fn ($c) => $c['lat'].','.$c['lng'])
            ->take(config('trip_routing.candidate_limit'));
        foreach ($candidates as $candidate) {
            try {
                $route = $this->routing->route([$start, $candidate, $end]);
            } catch (ValidationException) {
                continue;
            }
            $firstEnergy = $route['legs'][0]['distance'] / 1000 * $consumption;
            $secondEnergy = $route['legs'][1]['distance'] / 1000 * $consumption;
            if ($initial - $firstEnergy + 0.00000001 < $reserve || $target - $secondEnergy + 0.00000001 < $reserve) continue;
            $stop = array_intersect_key($candidate, array_flip([
                'source', 'station_id', 'location_id', 'id', 'name', 'lat', 'lng', 'is_simulated', 'stale',
            ]));
            $estimate = $this->charging($candidate, $capacity, ($initial - $firstEnergy) / $capacity * 100,
                (float) $data['target_soc'], $route['legs'][0]['duration'], (float) $data['current_soc']);
            $stop['kwh_est'] = $estimate['energy_kwh'];
            $stop['cost_est'] = $estimate['cost'];
            $stop['charging_minutes'] = $estimate['duration_minutes'];
            $arrival = ($target - $secondEnergy) / $capacity * 100;
            $estimates = [$estimate];
            if ($destination) {
                // Routing still accounts for the charge needed to reach the destination.
                // Its duration determines arrival-time pricing, not the user's quoted battery range.
                $required = $this->charging($candidate, $capacity, ($initial - $firstEnergy) / $capacity * 100,
                    (float) $data['target_soc'], $route['legs'][0]['duration']);
                $final = $this->charging($destination, $capacity, $arrival, (float) $data['target_soc'],
                    $route['duration'] + ($required['duration_minutes'] ?? 0) * 60, (float) $data['current_soc']);
                if ($required['duration_minutes'] === null && $final['energy_kwh'] > 0) {
                    $final['cost'] = null;
                    $final['unavailable_reason'] = 'The arrival time depends on the earlier charging stop. Its price could not be verified.';
                }
                // Quote the selected range once at the destination, not once per route leg.
                $estimates = [$final];
            }
            return $this->result($route, $start, $end, $stop, $arrival, $this->summary($capacity, $data, $estimates, $destination !== null));
        }
        throw ValidationException::withMessages(['route' =>
            'A safe route with one compatible charging stop could not be found. Try a shorter journey, a higher starting battery or a higher target charge. Refresh partner stations to check current availability.']);
    }

    private function result(array $route, array $start, array $end, ?array $stop, float $arrival, array $charging): array
    {
        $consumption = config('trip_routing.consumption_kwh_per_km');
        $warnings = [
            'Battery estimates assume '.($consumption * 100).' kWh per 100 km and a '.config('trip_routing.reserve_percent').'% reserve.',
            ($route['provider'] ?? null) === 'Google Routes'
                ? 'Google Maps driving time includes traffic at planning time. Conditions can change during your trip.'
                : 'Traffic and individual driving conditions can change the driving estimate.',
        ];
        if ($stop) {
            $warnings[] = 'Confirm connector compatibility and availability before travelling.';
            if ($stop['is_simulated']) $warnings[] = 'The suggested charging station is simulated.';
            if ($stop['stale']) $warnings[] = 'Station information is out of date. Refresh provider information.';
            if ($stop['cost_est'] === null) $warnings[] = 'The charging cost depends on provider pricing and is currently unavailable.';
        }
        return ['trip' => [
            'origin' => $start, 'destination' => $end, 'charger_stop' => $stop,
            'polyline' => $route['geometry'], 'total_distance_km' => round($route['distance'] / 1000, 3),
            'total_duration_min' => round($route['duration'] / 60, 2),
            'guidance' => NavigationGuidance::fromRoute($route),
            'driving_energy_kwh' => round($route['distance'] / 1000 * $consumption, 4),
            'arrival_soc' => round(max(0, min(100, $arrival)), 1),
            'charging_estimate' => $charging,
            'warnings' => $warnings, 'routing_provider' => $route['provider'] ?? null,
        ], 'options' => $stop ? [$stop] : []];
    }

    private function distance(array $a, array $b): float
    {
        $latitude = deg2rad($b['lat'] - $a['lat']);
        $longitude = deg2rad($b['lng'] - $a['lng']);
        $h = sin($latitude / 2) ** 2 + cos(deg2rad($a['lat'])) * cos(deg2rad($b['lat'])) * sin($longitude / 2) ** 2;
        return 12742 * asin(sqrt(max(0, min(1, $h))));
    }

    private function charging(array $candidate, float $capacity, float $arrival, float $target, float $driveSeconds, ?float $from = null): array
    {
        $from ??= $arrival;
        $energy = round(max(0, $capacity * ($target - $from) / 100), 6);
        $power = $candidate['power_kw'] ?? null;
        $estimate = ['station' => $candidate['name'], 'source' => $candidate['source'],
            'location_id' => (string) ($candidate['station_id'] ?? $candidate['location_id'] ?? ''),
            'connector_id' => $candidate['connector_id'] ?? null, 'power_kw' => $power,
            'standard' => $candidate['standard'] ?? null,
            'arrival_soc' => round($arrival, 1), 'from_soc' => $from, 'target_soc' => $target, 'energy_kwh' => $energy,
            'duration_minutes' => $energy === 0.0 ? 0 : ($power > 0 ? $energy / $power * 60 : null),
            'cost' => $energy === 0.0 ? 0 : null, 'currency' => 'MYR', 'unavailable_reason' => null];
        if ($energy === 0.0) return $estimate;
        if (empty($candidate['connector_id'])) {
            return [...$estimate, 'unavailable_reason' => 'Current connector power or pricing could not be verified.'];
        }
        if ($candidate['stale']) {
            return [...$estimate, 'unavailable_reason' => 'The provider’s prices could not be refreshed. Please try planning again.'];
        }
        try {
            $quote = $this->estimator->estimate($candidate['source'], $estimate['location_id'], $candidate['connector_id'],
                'energy', (string) $energy, CarbonImmutable::now('UTC')->addSeconds((int) ceil($driveSeconds)));
            return [...$estimate, 'duration_minutes' => $quote['duration_minutes'], 'cost' => $quote['breakdown']['total'],
                'connector' => $quote['connector'], 'starts_at' => $quote['starts_at'], 'breakdown' => $quote['breakdown']];
        } catch (HttpExceptionInterface|ModelNotFoundException $error) {
            $reason = $error instanceof HttpExceptionInterface && in_array($error->getStatusCode(), [409, 422], true)
                ? $error->getMessage() : 'The charging price could not be verified for your estimated arrival time.';
            return [...$estimate, 'unavailable_reason' => $reason];
        }
    }

    private function summary(float $capacity, array $data, array $estimates, bool $excludesEnRouteCharging = false): array
    {
        return ['battery_capacity_kwh' => $capacity, 'current_soc' => (float) $data['current_soc'],
            'requested_standard' => $data['connector_standard'] ?? null,
            'target_soc' => (float) $data['target_soc'], 'stops' => $estimates,
            'excludes_en_route_charging' => $excludesEnRouteCharging,
            'energy_kwh' => array_sum(array_column($estimates, 'energy_kwh')),
            'duration_minutes' => collect($estimates)->contains(fn ($e) => $e['duration_minutes'] === null) ? null : array_sum(array_column($estimates, 'duration_minutes')),
            'cost' => collect($estimates)->contains(fn ($e) => $e['cost'] === null) ? null : round(array_sum(array_column($estimates, 'cost')), 2),
            'currency' => 'MYR'];
    }
}
