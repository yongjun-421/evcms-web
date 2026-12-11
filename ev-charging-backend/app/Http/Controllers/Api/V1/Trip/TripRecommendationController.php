<?php

namespace App\Http\Controllers\Api\V1\Trip;

use App\Http\Controllers\Controller;
use App\Services\Trip\TripPlanner;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class TripRecommendationController extends Controller
{
    public function __invoke(Request $request, TripPlanner $planner)
    {
        $data = $request->validate([
            'vehicle_id' => ['required', 'integer', Rule::exists('vehicles', 'id')->where('member_id', $request->user()->id)],
            'start_lat' => 'required|numeric|between:-90,90', 'start_lng' => 'required|numeric|between:-180,180',
            'end_lat' => 'required|numeric|between:-90,90', 'end_lng' => 'required|numeric|between:-180,180',
            'current_soc' => 'required|numeric|between:0,100', 'target_soc' => 'required|numeric|between:0,100',
            'destination_charger' => 'sometimes|array:source,id',
            'destination_charger.source' => 'required_with:destination_charger|in:local,ocpi',
            'destination_charger.id' => 'required_with:destination_charger|string|max:100',
            'use_current_location' => 'sometimes|boolean',
            'connector_standard' => 'sometimes|in:CCS2,TYPE2,CHADEMO',
            'destination_connector_id' => ['sometimes', 'required', 'string', 'max:64', Rule::prohibitedIf(!$request->filled('destination_charger'))],
        ]);
        if (empty($data['destination_charger']) && round((float) $data['start_lat'], 6) === round((float) $data['end_lat'], 6)
            && round((float) $data['start_lng'], 6) === round((float) $data['end_lng'], 6)) {
            throw ValidationException::withMessages(['route' => 'Choose different start and destination locations.']);
        }
        try {
            return response()->json($planner->plan($request->user(), $data));
        } catch (RuntimeException $error) {
            report($error);
            return response()->json(['message' => 'Road routing is busy or unavailable. Please try again.'], 503);
        }
    }
}
