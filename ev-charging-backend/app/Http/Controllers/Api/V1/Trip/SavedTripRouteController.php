<?php

namespace App\Http\Controllers\Api\V1\Trip;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Services\Trip\RoadRouting;
use App\Services\Trip\NavigationGuidance;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class SavedTripRouteController extends Controller
{
    public function __invoke(Request $request, string $tripId, RoadRouting $routing)
    {
        $saved = Trip::with('waypoints', 'vehicle')->where('member_id', $request->user()->id)->findOrFail($tripId);
        if (!$saved->vehicle || (int) $saved->vehicle->member_id !== (int) $request->user()->id) {
            throw ValidationException::withMessages(['trip' => 'The saved vehicle is unavailable. Please plan this journey again.']);
        }
        if ($saved->waypoints->count() < 2 || $saved->waypoints->count() > 3) {
            throw ValidationException::withMessages(['trip' => 'This saved journey needs two locations and at most one charging stop. Please plan it again.']);
        }
        $points = $saved->waypoints->map(function ($point) {
            if (!is_numeric($point->latitude) || !is_numeric($point->longitude)
                || !is_finite((float) $point->latitude) || abs((float) $point->latitude) > 90
                || !is_finite((float) $point->longitude) || abs((float) $point->longitude) > 180) {
                throw ValidationException::withMessages(['trip' => 'This saved journey has incomplete locations. Please plan it again.']);
            }
            $charger = $point->ocpi_location_id ? ['source' => 'ocpi', 'id' => $point->ocpi_location_id]
                : ($point->station_id ? ['source' => 'local', 'id' => (string) $point->station_id] : null);
            return ['lat' => (float) $point->latitude, 'lng' => (float) $point->longitude, 'name' => $point->name,
                ...($charger ? ['charger' => $charger] : [])];
        })->all();
        try {
            $road = $routing->route($points);
        } catch (RuntimeException $error) {
            report($error);
            return response()->json(['message' => 'Road routing is busy or unavailable. Please try again.'], 503);
        }
        return response()->json([
            'saved_trip_id' => $saved->id, 'vehicle_id' => (int) $saved->vehicles_id,
            'start_battery_percent' => (float) $saved->start_battery_percent,
            'end_battery_percent' => (float) $saved->end_battery_percent,
            'target_soc' => $saved->target_battery_percent !== null ? (float) $saved->target_battery_percent : null,
            'trip' => [
                'origin' => $points[0], 'destination' => $points[count($points) - 1],
                'charger_stop' => count($points) === 3 ? [
                    ...$points[1], 'station_id' => $saved->waypoints[1]->station_id,
                    'source' => $points[1]['charger']['source'] ?? null,
                    'location_id' => $saved->waypoints[1]->ocpi_location_id,
                    'kwh_est' => null, 'cost_est' => null,
                ] : null,
                'polyline' => $road['geometry'], 'total_distance_km' => round($road['distance'] / 1000, 3),
                'total_duration_min' => round($road['duration'] / 60, 2), 'arrival_soc' => null,
                'guidance' => NavigationGuidance::fromRoute($road),
                'routing_provider' => $road['provider'] ?? null,
                'warnings' => [
                    'Road directions have been refreshed through your saved locations.',
                    'Check your current battery and charger availability before starting. Saved battery and charging estimates have not been recalculated.',
                ],
            ],
        ]);
    }
}
