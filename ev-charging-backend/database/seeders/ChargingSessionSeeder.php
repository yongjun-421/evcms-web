<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema; 
use Carbon\Carbon;
use Illuminate\Support\Str;

class ChargingSessionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Safe Truncate for Postgres/MySQL
        Schema::disableForeignKeyConstraints();
        DB::table('charging_sessions')->truncate();
        Schema::enableForeignKeyConstraints();

        $chargerIds = DB::table('chargers')->pluck('id')->toArray();
        $memberIds = DB::table('members')->pluck('id')->toArray();

        if (empty($chargerIds) || empty($memberIds)) {
            $this->command->error("No Chargers or Members found! Run those seeders first.");
            return;
        }

        $sessions = [];
        $rate = 1.50; // RM per kWh

        // Helper function to generate a batch of sessions
        $generateSessions = function ($year, $month, $count) use ($chargerIds, $memberIds, $rate, &$sessions) {
            for ($k = 0; $k < $count; $k++) {
                $energy = rand(10, 60); // Random kWh
                
                // Create a random date within that specific month/year
                $start = Carbon::createFromDate($year, $month, 1)
                            ->addDays(rand(0, 27)) 
                            ->setHour(rand(7, 23))
                            ->setMinute(rand(0, 59));
                
                $end = $start->copy()->addMinutes(rand(30, 150));

                $sessions[] = [
                    'transaction_id' => 'TX_' . Str::upper(Str::random(9)),
                    'charger_id' => $chargerIds[array_rand($chargerIds)],
                    'member_id' => $memberIds[array_rand($memberIds)],
                    'status' => 'Completed',
                    'start_time' => $start,
                    'end_time' => $end,
                    'energy_consumed' => $energy,
                    'cost' => $energy * $rate,
                    'created_at' => $start,
                    'updated_at' => $end,
                ];
            }
        };

        $this->command->info(" Generating Historical Data...");

        // =========================================================
        // 2. GENERATE LAST YEAR (Gray Line)
        // =========================================================
        $lastYear = Carbon::now()->subYear()->year;
        for ($m = 1; $m <= 12; $m++) {
            // ~30 to 60 sessions per month
            $generateSessions($lastYear, $m, rand(30, 60));
        }

        // =========================================================
        // 3. GENERATE THIS YEAR (Blue Line - Growth!)
        // =========================================================
        $thisYear = Carbon::now()->year;
        $currentMonth = Carbon::now()->month;
        
        // Generate up to the current month
        for ($m = 1; $m <= $currentMonth; $m++) {
            // ~50 to 100 sessions (Higher numbers to show growth trend)
            $generateSessions($thisYear, $m, rand(50, 100));
        }

        // =========================================================
        // 4. INSERT DATA
        // =========================================================
        // Insert in chunks of 500 to prevent memory issues
        $chunks = array_chunk($sessions, 500);
        foreach ($chunks as $chunk) {
            DB::table('charging_sessions')->insert($chunk);
        }

        $total = count($sessions);
        $this->command->info("Successfully generated $total sessions across $lastYear and $thisYear.");
    }
}