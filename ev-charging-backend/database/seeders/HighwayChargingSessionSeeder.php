<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema; 
use Carbon\Carbon;
use Illuminate\Support\Str;

class HighwayChargingSessionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Safe Truncate
        Schema::disableForeignKeyConstraints();
        DB::table('charging_sessions')->truncate();
        Schema::enableForeignKeyConstraints();

        // 2. Fetch Data
        $chargers = DB::table('chargers')
            ->join('stations', 'chargers.station_id', '=', 'stations.id')
            ->select('chargers.id as charger_id', 'stations.id as station_id')
            ->get();

        $members = DB::table('members')->pluck('id')->toArray();

        if ($chargers->isEmpty() || empty($members)) {
            $this->command->error("No Chargers or Members found! Run HighwayNetworkSeeder first.");
            return;
        }

        $chargersByStation = $chargers->groupBy('station_id');
        $stationIds = $chargersByStation->keys()->toArray();

        // ---------------------------------------------------------
        // 3. DEFINE STATION POPULARITY (The "Drastic Variance" Logic)
        // ---------------------------------------------------------
        // Randomly pick 20% of stations to be "Super Hubs" (e.g., KLCC, Tapah)
        // These will attract the vast majority of local traffic.
        $superHubCount = max(1, intval(count($stationIds) * 0.2)); 
        $superHubs = array_rand(array_flip($stationIds), $superHubCount);
        if (!is_array($superHubs)) $superHubs = [$superHubs];

        // The rest are "Remote Stations"
        $remoteStations = array_diff($stationIds, $superHubs);

        $this->command->info("🔥 Designated " . count($superHubs) . " Super Hubs vs " . count($remoteStations) . " Remote Stations.");

        // ---------------------------------------------------------
        // 4. ASSIGN USER PERSONAS
        // ---------------------------------------------------------
        $userPreferences = [];
        
        foreach ($members as $memberId) {
            $rand = rand(0, 100);

            if ($rand < 70) {
                // "The Urbanite" (70%): Lives near a Super Hub
                // 90% chance they use a Super Hub, 10% chance they live near a Remote one
                $pool = (rand(0, 100) < 90) ? $superHubs : $remoteStations;
                
                // Pick 1 specific station from that pool
                $preferredStation = $pool[array_rand($pool)];
                $userPreferences[$memberId] = [$preferredStation];
            
            } elseif ($rand < 95) {
                // "The Commuter" (25%): Travels between Hubs
                // Picks 2 Super Hubs and 1 Remote Station
                $hubs = (count($superHubs) >= 2) ? array_rand(array_flip($superHubs), 2) : $superHubs;
                if (!is_array($hubs)) $hubs = [$hubs];
                
                $remote = (count($remoteStations) >= 1) ? $remoteStations[array_rand($remoteStations)] : $hubs[0];
                
                $userPreferences[$memberId] = array_merge($hubs, [$remote]);
            
            } else {
                // "The Drifter" (5%): Truly random
                $userPreferences[$memberId] = null; 
            }
        }

        $sessions = [];
        $rate = 1.50; 

        // ---------------------------------------------------------
        // 5. GENERATE SESSIONS
        // ---------------------------------------------------------
        $generateSessions = function ($year, $month, $totalSessionsToGenerate) use ($chargersByStation, $members, $userPreferences, $rate, &$sessions, $stationIds, $superHubs) {
            
            for ($k = 0; $k < $totalSessionsToGenerate; $k++) {
                
                // A. Pick User
                $memberId = $members[array_rand($members)];
                $prefs = $userPreferences[$memberId];

                // B. Determine Station
                if ($prefs) {
                    // Stick to their preference
                    $stationId = $prefs[array_rand($prefs)];
                } else {
                    // Drifters favor Super Hubs slightly (reality check)
                    $stationId = (rand(0,100) < 60) 
                        ? $superHubs[array_rand($superHubs)] 
                        : $stationIds[array_rand($stationIds)];
                }

                if (!isset($chargersByStation[$stationId])) continue;
                
                // C. Pick Charger
                $stationChargers = $chargersByStation[$stationId];
                $chargerId = $stationChargers[rand(0, count($stationChargers) - 1)]->charger_id;

                // D. Data
                $energy = rand(10, 60); 
                $start = Carbon::createFromDate($year, $month, 1)
                            ->addDays(rand(0, 27)) 
                            ->setHour(rand(7, 23))
                            ->setMinute(rand(0, 59));
                $end = $start->copy()->addMinutes(rand(30, 150));

                $sessions[] = [
                    'transaction_id' => 'TX_' . Str::upper(Str::random(9)),
                    'charger_id' => $chargerId,
                    'member_id' => $memberId,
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

        $this->command->info("Generating High-Variance Traffic Data...");

        // LAST YEAR 
        $lastYear = Carbon::now()->subYear()->year;
        for ($m = 1; $m <= 12; $m++) {
            $generateSessions($lastYear, $m, rand(300, 450));
        }

        // THIS YEAR 
        $thisYear = Carbon::now()->year;
        $currentMonth = Carbon::now()->month;
        for ($m = 1; $m <= $currentMonth; $m++) {
            $generateSessions($thisYear, $m, rand(500, 700));
        }

        // Insert
        $chunks = array_chunk($sessions, 500);
        foreach ($chunks as $chunk) {
            DB::table('charging_sessions')->insert($chunk);
        }

        $total = count($sessions);
        $this->command->info("✅ Generated $total sessions with DRASTIC user variance.");
    }
}