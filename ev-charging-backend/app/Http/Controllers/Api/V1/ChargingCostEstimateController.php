<?php
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ChargingCostEstimator;
use Illuminate\Http\Request;

class ChargingCostEstimateController extends Controller {
    public function options(string $source, string $id, ChargingCostEstimator $estimator) {
        return response()->json(['data' => $estimator->options($source, $id)]);
    }
    public function estimate(Request $request, ChargingCostEstimator $estimator) {
        $data = $request->validate(['source' => 'required|in:local,ocpi', 'location_id' => 'required|string|max:40',
            'connector_id' => 'required|string|max:64', 'mode' => 'required|in:energy,duration', 'value' => 'required|numeric|gt:0|max:10080|decimal:0,2']);
        return response()->json(['data' => $estimator->estimate($data['source'], $data['location_id'], $data['connector_id'], $data['mode'], (string) $data['value'])]);
    }
}
