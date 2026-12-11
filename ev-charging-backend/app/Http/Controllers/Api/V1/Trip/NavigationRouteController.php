<?php

namespace App\Http\Controllers\Api\V1\Trip;

use App\Http\Controllers\Controller;
use App\Services\Trip\RoadRouting;
use App\Services\Trip\NavigationGuidance;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class NavigationRouteController extends Controller
{
    public function __invoke(Request $request, RoadRouting $routing)
    {
        $data = $request->validate([
            'points' => 'required|array|min:2|max:3',
            'points.*.latitude' => 'required|numeric|between:-90,90',
            'points.*.longitude' => 'required|numeric|between:-180,180',
        ]);
        $points = array_map(fn ($point) => ['lat' => (float) $point['latitude'], 'lng' => (float) $point['longitude']], $data['points']);
        if (count(array_unique(array_map(fn ($point) => sprintf('%.6F,%.6F', $point['lat'], $point['lng']), $points))) < 2) {
            throw ValidationException::withMessages(['points' => 'The current position and route targets must be different.']);
        }
        try {
            $road = $routing->route($points, 1000, 100);
        } catch (RuntimeException $error) {
            report($error);
            return response()->json(['message' => 'Road routing is busy or unavailable. Please try again.'], 503);
        }
        return response()->json(['data' => [
            'polyline' => $road['geometry'], 'distance_m' => $road['distance'], 'duration_s' => $road['duration'],
            'routing_provider' => $road['provider'] ?? null,
            'guidance' => NavigationGuidance::fromRoute($road),
        ]]);
    }
}
