<?php

namespace App\Http\Controllers\Api\Admin\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Charger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log; 
use Carbon\Carbon;

class PredictiveMaintenanceController extends Controller
{
    public function index()
    {
        // 1. Fetch Data with History (Last 14 days)
        $chargers = Charger::with(['station', 'data' => function($query) {
            // Fetch data points from the last 14 days to calculate historical means/stds
            $query->where('created_at', '>=', Carbon::now()->subDays(14));
        }])->get();

        if ($chargers->isEmpty()) {
            return response()->json(['status' => 'error', 'message' => 'No chargers found'], 404);
        }

        // 2. Prepare FULL 25-Feature Payload
        $payload = $chargers->map(function ($charger) {
            
            // --- A. PREPARE HISTORY ---
            // Calculate voltage instability for historical data points
            $history14d = $charger->data->map(function ($item) {
                // Instability = Absolute Difference from Nominal (230V) / Nominal
                $item->voltage_instability_calc = abs($item->voltage - 230) / 230;
                return $item;
            });

            // Filter for 7-day history 
            $sevenDaysAgo = Carbon::now()->subDays(7);
            $history7d = $history14d->filter(function ($item) use ($sevenDaysAgo) {
                return $item->created_at >= $sevenDaysAgo;
            });

            // --- B. HELPER: Calculate Stats (Used primarily for Standard Deviation) ---
            $calcStats = function ($collection, $key) {
                $count = $collection->count();
                if ($count === 0) return ['mean' => 0, 'std' => 0];

                $mean = $collection->avg($key);
                
                $sumSquares = $collection->reduce(function ($carry, $item) use ($key, $mean) {
                    return $carry + pow($item->$key - $mean, 2);
                }, 0);
                
                // Use sample variance calculation (n-1)
                $variance = ($count > 1) ? $sumSquares / ($count - 1) : 0;
                
                return ['mean' => $mean, 'std' => sqrt($variance)];
            };

            // --- C. CALCULATE RAW STATS ---
            $temp14 = $calcStats($history14d, 'temperature');
            $temp7  = $calcStats($history7d, 'temperature');
            $volt14 = $calcStats($history14d, 'voltage_instability_calc');
            $volt7  = $calcStats($history7d, 'voltage_instability_calc');
            $err14  = $calcStats($history14d, 'error_rate');
            $err7   = $calcStats($history7d, 'error_rate');

            // --- D. REACTIVE SYNC LOGIC ---
            // If the current LIVE data is critical, assume the rolling average reflects this spike.
            
            $meanTemp14 = $temp14['mean'];
            $meanVolt14 = $volt14['mean'];
            $meanErr14  = $err14['mean'];
            
            // Threshold 1: Overheating (Example: >80C)
            if ($charger->avg_peak_temp > 80) {
                $meanTemp14 = $charger->avg_peak_temp; 
            }
            // Threshold 2: Voltage Unstability (Example: >10% instability)
            if ($charger->voltage_instability > 0.10) {
                $meanVolt14 = $charger->voltage_instability;
            }
            // Threshold 3: High Error Rate (Example: >10% error)
            if ($charger->error_rate > 0.10) {
                $meanErr14 = $charger->error_rate;
            }

            // Check the input for critical chargers (ID 2 and 3)
            if (in_array($charger->id, [2, 3])) {
                Log::warning("Charger ID {$charger->id} - Predictive Input Check:");
                Log::warning("  LIVE: Temp={$charger->avg_peak_temp}, Volt={$charger->voltage_instability}, Err={$charger->error_rate}");
                Log::warning("  SYNCED MEANS: Temp Mean={$meanTemp14}, Volt Mean={$meanVolt14}, Err Mean={$meanErr14}");
            }

            // --- E. BUILD PAYLOAD ---
            return [
                // Live Data
                'ambient_temp' => $charger->ambient_temp,
                'avg_peak_temp' => $charger->avg_peak_temp,
                'voltage_instability' => $charger->voltage_instability,
                'error_rate' => $charger->error_rate,
                'sessions_today' => $charger->sessions_today,
                'last_maintenance' => $charger->last_maintenance, 
                
                // REACTIVE Means 
                'avg_peak_temp_roll_mean_7d' => $meanTemp14, // Use the synchronized value
                'avg_peak_temp_roll_mean_14d' => $meanTemp14,
                
                'voltage_instability_roll_mean_7d' => $meanVolt14,
                'voltage_instability_roll_mean_14d' => $meanVolt14,
                
                'error_rate_roll_mean_7d' => $meanErr14,
                'error_rate_roll_mean_14d' => $meanErr14,
                
                // Other Rolling Means (use existing data)
                'sessions_today_roll_mean_7d' => $charger->sessions_today_roll_mean_14d,
                'sessions_today_roll_mean_14d' => $charger->sessions_today_roll_mean_14d,

                // Standard Deviations (These can remain based on actual history)
                'avg_peak_temp_roll_std_7d' => $temp7['std'],
                'avg_peak_temp_roll_std_14d' => $temp14['std'],
                'voltage_instability_roll_std_7d' => $volt7['std'],
                'voltage_instability_roll_std_14d' => $volt14['std'],
                'error_rate_roll_std_7d' => $err7['std'],
                'error_rate_roll_std_14d' => $err14['std'],
                
                // Defaulting session std to low variance as per simulation design
                'sessions_today_roll_std_7d' => 0.5,
                'sessions_today_roll_std_14d' => 0.5,

                // Dummy features for the AI model
                'model_type_Model-B' => 0, 
                'model_type_Model-C' => 0,
            ];
        });

        // 3. Send to Render API
        $pythonApiUrl = 'https://fyp-predictive-api.onrender.com/predict';
        $predictions = [];
        
        Log::info('--- AI PREDICTIVE PAYLOAD START ---');
        Log::info(json_encode($payload->toArray(), JSON_PRETTY_PRINT));
        Log::info('--- AI PREDICTIVE PAYLOAD END ---');

        try {
            
            $response = Http::withoutVerifying()->timeout(30)->post($pythonApiUrl, $payload->toArray());
            if ($response->successful()) {
                $predictions = $response->json();
            } else {
                Log::error('Python API Error: ' . $response->body());
            }
        } catch (\Exception $e) {
            Log::error('Python API Connection Failed: ' . $e->getMessage());
        }

        // 4. Merge Results
        $enrichedData = $chargers->map(function ($charger, $index) use ($predictions) {
            $pred = $predictions[$index] ?? [];
            $prob = $pred['probability'] ?? 0;
            $rawRisk = $pred['risk_level'] ?? 'Low';

            // Check against Python API's prediction threshold 
            if ($rawRisk === 'High' || $prob > 0.50) {
                $refinedRisk = 'High'; 
            } else {
                $refinedRisk = 'Low';
            }

            $fullAddress = $charger->station ? $charger->station->address : 'Unknown Address';
            $shortLocation = 'Unknown';

            if ($fullAddress !== 'Unknown Address') {
                $parts = explode(',', $fullAddress);
                $lastPart = trim(end($parts)); 
                // Remove postcodes (digits) 
                $shortLocation = trim(preg_replace('/[0-9]+/', '', $lastPart));
            }

            return [
                'id' => $charger->id,
                'name' => $charger->station ? $charger->station->name : 'Unknown Station',
                'location' => $shortLocation, 
                'full_address' => $fullAddress,
                'last_maintenance' => $charger->last_maintenance,
                'voltage' => $charger->voltage_instability,
                'temperature' => $charger->avg_peak_temp,
                'risk_level' => $refinedRisk, 
                'probability' => $prob,
                'root_cause' => $pred['root_cause'] ?? 'System Nominal',
                'status' => $pred['status'] ?? 'Normal'
            ];
        });

        return response()->json(['status' => 'success', 'data' => $enrichedData]);
    }
}