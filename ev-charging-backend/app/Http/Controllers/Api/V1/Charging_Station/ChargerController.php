<?php

namespace App\Http\Controllers\Api\V1\Charging_Station;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Charger;

class ChargerController extends Controller
{
    public function getChargersForStation($stationId)
    {
        $chargers = Charger::where('station_id', $stationId)->get();
        return response()->json($chargers->map(fn ($charger) => app(\App\Services\LocalChargerAvailability::class)->charger($charger)));
    }
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
        $charger = Charger::with('station')->find($id);
        return response()->json($charger ? app(\App\Services\LocalChargerAvailability::class)->charger($charger) : null, 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
