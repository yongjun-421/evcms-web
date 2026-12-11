<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Charger;
use App\Models\ChargerData;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema; // Import Schema Facade

class ChargerHistorySeeder extends Seeder
{
    public function run()
    {
        // 1. CLEAR OLD DATA (Database Agnostic Way)
        
        Schema::disableForeignKeyConstraints();
        ChargerData::truncate();
        Schema::enableForeignKeyConstraints();

        $chargers = Charger::all();
        
        if ($chargers->isEmpty()) {
            $this->command->info("No chargers found! Please seed chargers first.");
            return;
        }

        $this->command->info("Generating 14 days of HEALTHY history for " . $chargers->count() . " chargers...");

        // 2. Loop through every charger
        foreach ($chargers as $charger) {
            $dataPoints = [];
            
            // Start from 14 days ago up to NOW
            $now = Carbon::now();
            $startDate = $now->copy()->subDays(14);
            
            $currentDate = $startDate->copy();

            // Generate 1 record per hour
            while ($currentDate <= $now) {
                
                // --- HEALTHY PARAMETERS ---
                // Voltage: 230V +/- 1.5V (Very stable)
                $voltage = 230 + (rand(-15, 15) / 10);
                
                // Temp: 35°C to 45°C (Normal operating temp)
                $temp = 35 + (rand(0, 100) / 10);
                
                // Error Rate: 0.00 to 0.01 (Basically zero errors)
                $error = rand(0, 1) / 1000;

                // Ambient: 28°C to 32°C
                $ambient = 30 + (rand(-20, 20) / 10);

                $dataPoints[] = [
                    'charger_id' => $charger->id,
                    'voltage' => $voltage,
                    'temperature' => $temp,
                    'ambient_temp' => $ambient,
                    'error_rate' => $error,
                    'created_at' => $currentDate->toDateTimeString(),
                    'updated_at' => $currentDate->toDateTimeString(),
                ];

                $currentDate->addHour();
            }

            // Bulk Insert for speed
            ChargerData::insert($dataPoints);

            // 3. Update the PARENT Charger to match the latest "Healthy" state
            // This ensures the dashboard doesn't show "Null" before you start the proxy
            $lastEntry = end($dataPoints);
            
            $charger->update([
                'voltage_instability' => abs($lastEntry['voltage'] - 230) / 230,
                'avg_peak_temp' => $lastEntry['temperature'],
                'ambient_temp' => $lastEntry['ambient_temp'],
                'error_rate' => $lastEntry['error_rate'],
                'last_maintenance' => $now,
                
                // Reset rolling averages to "Perfect"
                'avg_peak_temp_roll_mean_14d' => 40.0, 
                'voltage_instability_roll_mean_14d' => 0.002, 
                'error_rate_roll_mean_14d' => 0.001,
            ]);
        }

        $this->command->info("✅ Success! Database populated with healthy baseline data.");
    }
}