<?php

namespace App\Http\Controllers\Api\V1\Trip;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Trip\StoreTripRequest;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TripController extends Controller
{
    //
    public function index(){
        $data = Trip::with(['waypoints', 'vehicle'])
            ->where('member_id', auth()->id())
            ->get();

        return response()->json([
            'message' => 'Retrived Trips Successful',
            'data'    => $data
        ],200);
    }

    public function store(StoreTripRequest $request){
        $data = $request->validated();
        $data['member_id'] = auth()->id();
        if (config('trip_routing.provider') === 'google') {
            // Save the user's waypoints, not Google route content. Recompute on reopening.
            $data['total_distance'] = null;
            $data['driving_time'] = null;
        }
        $trip = DB::transaction(function () use ($data) {
            $waypoints = $data['waypoints'] ?? [];
            unset($data['waypoints']);
            // Optional reference fields can change the insertion order of
            // validated keys. Keep the submitted waypoint sequence.
            ksort($waypoints, SORT_NUMERIC);
            $trip = Trip::create($data);
            foreach (array_values($waypoints) as $index => $point) {
                $trip->waypoints()->create([...$point, 'sequence_order' => $index + 1]);
            }
            return $trip->load('waypoints', 'vehicle');
        });

        return response()->json([
            'message' => 'Stored Trip',
            'data'    => $trip
        ],200);
    }
    
    public function delete($id){
        $trip = Trip::where('member_id', auth()->id())->findOrFail($id);

        $trip->delete();

        return response()->json([
            'message' => 'Deleted Trip',
        ],200);
    }
}
