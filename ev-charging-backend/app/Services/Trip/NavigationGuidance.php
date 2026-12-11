<?php

namespace App\Services\Trip;

class NavigationGuidance
{
    // Missing/malformed maneuvers must never become invented turn instructions.
    public static function fromRoute(array $route): ?array
    {
        $legs = [];
        $count = 0;
        foreach ($route['legs'] ?? [] as $leg) {
            if (!is_array($leg['steps'] ?? null) || count($leg['steps']) < 2) return null;
            $steps = [];
            foreach ($leg['steps'] as $step) {
                if (++$count > 5000) return null;
                $maneuver = $step['maneuver'] ?? [];
                $point = $maneuver['location'] ?? [];
                if (!self::nonnegative($step['distance'] ?? null) || !self::nonnegative($step['duration'] ?? null)
                    || !is_string($maneuver['type'] ?? null) || !$maneuver['type']
                    || !is_array($point) || count($point) !== 2
                    || !is_numeric($point[0]) || !is_numeric($point[1])
                    || !is_finite((float) $point[0]) || !is_finite((float) $point[1])
                    || abs($point[0]) > 180 || abs($point[1]) > 90) return null;
                $steps[] = [
                    'distance_m' => $step['distance'], 'duration_s' => $step['duration'],
                    'name' => is_string($step['name'] ?? null) ? mb_substr($step['name'], 0, 200) : '',
                    'type' => mb_substr($maneuver['type'], 0, 40),
                    'modifier' => is_string($maneuver['modifier'] ?? null) ? mb_substr($maneuver['modifier'], 0, 30) : '',
                    'exit' => is_int($maneuver['exit'] ?? null) && $maneuver['exit'] > 0 ? $maneuver['exit'] : null,
                    'latitude' => (float) $point[1], 'longitude' => (float) $point[0],
                    ...(is_string($step['instruction'] ?? null) ? ['instruction' => mb_substr($step['instruction'], 0, 2000)] : []),
                ];
            }
            if ($steps[0]['type'] !== 'depart' || end($steps)['type'] !== 'arrive'
                || abs(array_sum(array_column($steps, 'distance_m')) - $leg['distance']) > max(2, count($steps) * 0.2)
                || abs(array_sum(array_column($steps, 'duration_s')) - $leg['duration']) > max(2, count($steps) * 0.2)) return null;
            $legs[] = ['distance_m' => $leg['distance'], 'duration_s' => $leg['duration'], 'steps' => $steps];
        }
        return $legs ? ['distance_m' => $route['distance'], 'duration_s' => $route['duration'], 'legs' => $legs] : null;
    }

    private static function nonnegative(mixed $value): bool
    {
        return (is_float($value) || is_int($value)) && is_finite((float) $value) && $value >= 0;
    }
}
