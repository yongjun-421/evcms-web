<?php

namespace App\Services\Trip;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class RoadRouting
{
    public function route(array $points, int $radius = 1000, ?int $originRadius = null): array
    {
        if (config('trip_routing.provider') === 'google') {
            return app(GoogleRoadRouting::class)->route($points, $radius, $originRadius);
        }
        if (config('trip_routing.provider') !== 'osrm') {
            throw new RuntimeException('The road routing provider is not configured.');
        }
        $base = config('trip_routing.base_url');
        $coordinates = implode(';', array_map(fn ($p) => sprintf('%.6F,%.6F', $p['lng'], $p['lat']), $points));
        $radii = array_fill(0, count($points), $radius);
        if ($originRadius !== null) $radii[0] = $originRadius;
        $radii = implode(';', $radii);
        $key = 'trip-road-guidance-v1:'.hash('sha256', $base.$coordinates.':'.$radii);
        try {
            return Cache::remember($key, 600, function () use ($base, $coordinates, $points, $radii) {
                // All members share this lock and request spacing for the public development server.
                return Cache::lock('trip-road-upstream', 20)->block(3, function () use ($base, $coordinates, $points, $radii) {
                    $previous = (float) Cache::get('trip-road-last-request', 0);
                    $wait = max(0, 1.05 - (microtime(true) - $previous));
                    if ($wait > 0) usleep((int) ceil($wait * 1000000));
                    Cache::put('trip-road-last-request', microtime(true), 60);
                    $response = Http::withUserAgent('FYP-EV-Charger/1.0 (student development project)')
                        ->acceptJson()->withoutRedirecting()->connectTimeout(4)->timeout(10)
                        ->get($base.'/route/v1/driving/'.$coordinates, [
                            'overview' => 'full', 'geometries' => 'polyline', 'steps' => 'true',
                            'radiuses' => $radii,
                        ]);
                    $body = $response->json();
                    if (in_array($body['code'] ?? null, ['NoRoute', 'NoSegment'], true)) {
                        throw ValidationException::withMessages(['route' => 'No driving route was found near these locations. Try more specific road addresses.']);
                    }
                    $route = $body['routes'][0] ?? null;
                    if (!$response->successful() || ($body['code'] ?? null) !== 'Ok' || !is_array($route)
                        || !is_string($route['geometry'] ?? null) || $route['geometry'] === ''
                        || !$this->positive($route['distance'] ?? null) || !$this->positive($route['duration'] ?? null)
                        || !is_array($route['legs'] ?? null) || count($route['legs']) !== count($points) - 1) {
                        throw new RuntimeException('Road routing is temporarily unavailable. Please try again.');
                    }
                    foreach ($route['legs'] as $leg) {
                        if (!$this->nonnegative($leg['distance'] ?? null) || !$this->nonnegative($leg['duration'] ?? null)) {
                            throw new RuntimeException('The routing service returned incomplete directions.');
                        }
                    }
                    if (abs(array_sum(array_column($route['legs'], 'distance')) - $route['distance']) > count($points)
                        || abs(array_sum(array_column($route['legs'], 'duration')) - $route['duration']) > count($points)) {
                        throw new RuntimeException('The routing service returned inconsistent directions.');
                    }
                    return [...$route, 'provider' => 'OSRM'];
                });
            });
        } catch (ConnectionException|LockTimeoutException) {
            throw new RuntimeException('Road routing is busy or unavailable. Please try again.');
        }
    }

    private function nonnegative(mixed $value): bool
    {
        return (is_float($value) || is_int($value)) && is_finite((float) $value) && $value >= 0;
    }

    private function positive(mixed $value): bool
    {
        return $this->nonnegative($value) && $value > 0;
    }
}
