<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use App\Models\Maintenance;
use App\Models\Charger;
use Carbon\Carbon;
use Faker\Factory as Faker;

class MaintenanceSeeder extends Seeder
{
    public function run()
    {
        Schema::disableForeignKeyConstraints();
        Maintenance::truncate();
        Schema::enableForeignKeyConstraints();

        $faker = Faker::create();
        $chargers = Charger::all();

        if ($chargers->isEmpty()) {
            $this->command->info('No chargers found. Please seed Chargers first.');
            return;
        }

        $repairTypes = [
            'Cable Replacement', 'Screen Repair', 'Software Update',
            'Connector Lock Failure', 'Internal Component Replacement',
            'Emergency Stop Button Reset', 'Cleaning and Inspection'
        ];

        // =================================================================
        // PHASE 1: BACKGROUND DATA (Spread evenly across 2024 & 2025)
        // =================================================================
        foreach ($chargers as $charger) {
            // 60% chance a charger has maintenance history
            if (rand(0, 100) < 60) {
                // Generate 2-4 records per charger
                $count = rand(2, 4); 

                for ($i = 0; $i < $count; $i++) {
                    // FIX: Go back up to 700 days to ensure we hit 2024
                    $daysAgo = rand(10, 700); 
                    $startDate = Carbon::now()->subDays($daysAgo);
                    $endDate = $startDate->copy()->addHours(rand(2, 48));

                    // Make older records (2024) slightly cheaper naturally
                    $isOld = $startDate->year == 2024;
                    $cost = $isOld ? rand(100, 400) : rand(150, 500);

                    Maintenance::create([
                        'charger_id' => $charger->id,
                        'performed_by' => $faker->name,
                        'repair_type' => $repairTypes[array_rand($repairTypes)],
                        'description' => $faker->sentence(6),
                        'cost' => $cost,
                        'status' => 'completed',
                        'start_date' => $startDate->format('Y-m-d'),
                        'end_date' => $endDate->format('Y-m-d'),
                        'start_time' => $startDate,
                        'end_time' => $endDate,
                    ]);
                }
            }
        }

        // =================================================================
        // PHASE 2: ACTIVE MAINTENANCE (Current 2025 Issues)
        // =================================================================
        $brokenChargers = $chargers->random(min(2, $chargers->count()));

        foreach ($brokenChargers as $charger) {
            $startDate = Carbon::now()->subHours(rand(1, 5));

            Maintenance::create([
                'charger_id' => $charger->id,
                'performed_by' => 'Senior Tech ' . $faker->firstName,
                'repair_type' => 'Critical System Failure',
                'description' => 'Charger reported overheating. Unit shut down for inspection.',
                'cost' => 0.00,
                'status' => 'in-progress',
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $startDate->format('Y-m-d'),
                'start_time' => $startDate,
                'end_time' => null,
            ]);

            $charger->update(['status' => 'Maintenance']);
        }

        // =================================================================
        // PHASE 3: COMPARISON CONTROL (Fine-tune the percentage)
        // =================================================================
        // We inject specific high-value records to ensure 2025 > 2024 but not by 1000%
        $comparisonYears = [2024, 2025];

        foreach ($comparisonYears as $year) {
            // Create 5 fixed records per year
            for ($i = 0; $i < 5; $i++) {
                $charger = $chargers->random();
                $month = rand(1, 12);
                $day = rand(1, 28);
                $startDate = Carbon::create($year, $month, $day, 10, 0, 0);
                $endDate = $startDate->copy()->addHours(4);

                // 2024: Base Cost | 2025: Base Cost + 40% roughly
                $cost = ($year === 2024) ? rand(300, 600) : rand(450, 800);

                Maintenance::create([
                    'charger_id' => $charger->id,
                    'performed_by' => $faker->name,
                    'repair_type' => 'Annual Service',
                    'description' => 'Controlled comparison record for ' . $year,
                    'cost' => $cost,
                    'status' => 'completed',
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d'),
                    'start_time' => $startDate,
                    'end_time' => $endDate,
                ]);
            }
        }

        $this->command->info('✅ Maintenance seeded. 2024 vs 2025 balanced.');
    }
}