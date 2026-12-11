<?php

namespace App\Http\Controllers\Api\V1\Trip;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Trip\StoreWaypointRequest;
use App\Models\Waypoint;
use Illuminate\Http\Request;

class WaypointController extends Controller
{
    //
    public function store(StoreWaypointRequest $request){
        $data = $request->validated();

        $waypoint = Waypoint::create($data);
        
        return response()->json([
            'message' => 'Stored Waypoint',
            'data'    => $waypoint
        ],200);
    }
}
