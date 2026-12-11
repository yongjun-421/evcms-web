<?php

namespace App\Http\Controllers\Api\Admin\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Charger;
use App\Models\ChargerData; 
use Illuminate\Support\Facades\DB;

class ChargerDataController extends Controller
{
    public function update(Request $request)
    {
        // 1. Validate incoming data
        $validated = $request->validate([
            'station_id' => 'required|integer',
            'voltage' => 'required|numeric',
            'temperature' => 'required|numeric',
            'error_rate' => 'required|numeric', 
        ]);

        $chargers = Charger::where('station_id', $validated['station_id'])->get();

        if ($chargers->isEmpty()) {
            return response()->json(['message' => 'No chargers found for this station'], 404);
        }

        // 2. GENERATE DYNAMIC "JITTER" (The Loop Effect)
        $baseVoltage = $validated['voltage'];
        $baseTemp = $validated['temperature'];
        $liveErrorRate = $validated['error_rate'];

        foreach ($chargers as $charger) {
            $liveVoltage = $baseVoltage + (rand(-50, 50) / 10); 
            $livePeakTemp = $baseTemp + (rand(-20, 20) / 10);
            $liveAmbientTemp = 30 + (rand(-10, 10) / 10);
            $variance = abs($liveVoltage - 230) / 230; 

            //Log Historical Data 
            ChargerData::create([
                'charger_id' => $charger->id,
                'voltage' => $liveVoltage,
                'temperature' => $livePeakTemp,
                'ambient_temp' => $liveAmbientTemp,
                'error_rate' => $liveErrorRate,
                // created_at is auto-set to now()
            ]);

            // Update Parent "Live" Status (Keeps Dashboard working)
            $charger->update([
                'voltage_instability' => $variance,
                'avg_peak_temp' => $livePeakTemp,
                'ambient_temp' => $liveAmbientTemp,
                'error_rate' => $liveErrorRate,
                'last_maintenance' => now(),
                
                // Update Sessions Count
                'sessions_today' => DB::raw('sessions_today + 1'),
                'sessions_today_roll_mean_14d' => DB::raw('sessions_today_roll_mean_14d * 0.9 + 1'),
                
                // Simulated Rolling Updates 
                'avg_peak_temp_roll_mean_14d' => $livePeakTemp, 
                'voltage_instability_roll_mean_14d' => $variance,
                'error_rate_roll_mean_14d' => $liveErrorRate,
            ]);
        }

        return response()->json([
            'message' => 'Charger metrics recorded successfully',
            'station_id' => $validated['station_id'],
            'chargers_updated' => $chargers->count()
        ]);
    }
}