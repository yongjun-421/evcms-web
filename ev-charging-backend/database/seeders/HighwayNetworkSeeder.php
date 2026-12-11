<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Station;
use App\Models\Charger;

class HighwayNetworkSeeder extends Seeder
{
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        
        DB::table('charging_sessions')->truncate(); 
        
        DB::statement('TRUNCATE TABLE chargers RESTART IDENTITY CASCADE');
        DB::statement('TRUNCATE TABLE stations RESTART IDENTITY CASCADE');
        
        Schema::enableForeignKeyConstraints();

        // ------------------------------------------------------------
        // 1. STATIONS (Comprehensive Network)
        // ------------------------------------------------------------
        $stations = [
            // === CENTRAL REGION (Kuala Lumpur / Selangor) ===
            [
                'id' => 1, 'name' => 'Suria KLCC Charging Station', 'operator' => 'JomCharge',
                'address' => 'Suria KLCC, Kuala Lumpur City Centre, 50088 Kuala Lumpur',
                'picture' => 'https://images.unsplash.com/photo-1593941707882-a5bba14938c7?auto=format&fit=crop&q=80&w=1000',
                'latitude' => 3.1585, 'longitude' => 101.7121, 'operating_hours' => '10:00 AM - 10:00 PM',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 2, 'name' => 'Pavilion Kuala Lumpur', 'operator' => 'ChargeEV',
                'address' => '168, Bukit Bintang St, Bukit Bintang, 55100 Kuala Lumpur',
                'picture' => 'https://images.unsplash.com/photo-1617788138017-80ad40651399?auto=format&fit=crop&q=80&w=1000',
                'latitude' => 3.1498, 'longitude' => 101.6932, 'operating_hours' => '10:00 AM - 10:00 PM',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 3, 'name' => 'Mid Valley Megamall', 'operator' => 'Gentari',
                'address' => 'Lingkaran Syed Putra, Mid Valley City, 59200 Kuala Lumpur',
                'picture' => 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?auto=format&fit=crop&q=80&w=1000',
                'latitude' => 3.1320, 'longitude' => 101.6839, 'operating_hours' => '24/7',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 4, 'name' => 'TAR UMT Kuala Lumpur', 'operator' => 'Go-e',
                'address' => 'Jalan Genting Kelang, Setapak, 53300 Kuala Lumpur',
                'picture' => 'https://images.unsplash.com/photo-1593941707882-a5bba14938c7?auto=format&fit=crop&q=80&w=1000',
                'latitude' => 3.203692, 'longitude' => 101.722439, 'operating_hours' => '8:00 AM - 6:00 PM',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 5, 'name' => 'Sunway Pyramid', 'operator' => 'Gentari',
                'address' => '3, Jalan PJS 11/15, Bandar Sunway, 47500 Petaling Jaya',
                'picture' => 'https://images.unsplash.com/photo-1646330024318-97c9b999a46e?auto=format&fit=crop&q=80&w=1000',
                'latitude' => 3.0733, 'longitude' => 101.6078, 'operating_hours' => '10:00 AM - 10:00 PM',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 6, 'name' => 'IOI City Mall Putrajaya', 'operator' => 'Tesla',
                'address' => 'Lebuh IRC, IOI Resort City, 62502 Putrajaya',
                'picture' => 'https://images.unsplash.com/photo-1575554035657-3f33dfc2c069?auto=format&fit=crop&q=80&w=1000',
                'latitude' => 2.9700, 'longitude' => 101.7144, 'operating_hours' => '10:00 AM - 10:00 PM',
                'created_at' => now(), 'updated_at' => now(),
            ],

            // === NORTHERN ROUTE (Perak / Penang) ===
            [
                'id' => 7, 'name' => 'Shell Recharge Tapah R&R (Northbound)', 'operator' => 'Shell Recharge',
                'address' => 'North-South Expy, 35000 Tapah, Perak',
                'picture' => 'https://images.unsplash.com/photo-1620712943543-bcc4688e7485?auto=format&fit=crop&q=80&w=1000',
                'latitude' => 4.2505, 'longitude' => 101.3120, 'operating_hours' => '24/7',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 8, 'name' => 'Petronas Simpang Pulai (Ipoh South)', 'operator' => 'Gentari',
                'address' => 'Lot 123, Lebuhraya Utara-Selatan, 31300 Ipoh, Perak',
                'picture' => 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?auto=format&fit=crop&q=80&w=1000',
                'latitude' => 4.5667, 'longitude' => 101.1235, 'operating_hours' => '24/7',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 9, 'name' => 'XPark Sunway City Ipoh', 'operator' => 'ChargeEV',
                'address' => 'Jalan Tambun, 31150 Ipoh, Perak',
                'picture' => 'https://images.unsplash.com/photo-1617788138017-80ad40651399?auto=format&fit=crop&q=80&w=1000',
                'latitude' => 4.6253, 'longitude' => 101.1558, 'operating_hours' => '10:00 AM - 11:00 PM',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 10, 'name' => 'Gurney Plaza Penang', 'operator' => 'JomCharge',
                'address' => '170, Gurney Dr, Pulau Tikus, 10250 George Town, Penang',
                'picture' => 'https://images.unsplash.com/photo-1593941707882-a5bba14938c7?auto=format&fit=crop&q=80&w=1000',
                'latitude' => 5.4375, 'longitude' => 100.3099, 'operating_hours' => '10:00 AM - 10:00 PM',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 11, 'name' => 'IKEA Batu Kawan', 'operator' => 'ChargeEV',
                'address' => '752, Persiaran Cassia Selatan 8, 14110 Bandar Cassia, Penang',
                'picture' => 'https://images.unsplash.com/photo-1593941707882-a5bba14938c7?auto=format&fit=crop&q=80&w=1000',
                'latitude' => 5.2333, 'longitude' => 100.4333, 'operating_hours' => '10:00 AM - 10:00 PM',
                'created_at' => now(), 'updated_at' => now(),
            ],

            // === SOUTHERN ROUTE (Negeri Sembilan / Melaka / Johor) ===
            [
                'id' => 12, 'name' => 'Shell R&R Seremban (Southbound)', 'operator' => 'Shell Recharge',
                'address' => 'North-South Expy, 70300 Seremban, Negeri Sembilan',
                'picture' => 'https://images.unsplash.com/photo-1620712943543-bcc4688e7485?auto=format&fit=crop&q=80&w=1000',
                'latitude' => 2.7450, 'longitude' => 101.9000, 'operating_hours' => '24/7',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 13, 'name' => 'Ayer Keroh R&R (Southbound)', 'operator' => 'TNB Electron',
                'address' => 'North-South Expy, 75450 Melaka',
                'picture' => 'https://images.unsplash.com/photo-1617788138017-80ad40651399?auto=format&fit=crop&q=80&w=1000',
                'latitude' => 2.3900, 'longitude' => 102.1900, 'operating_hours' => '24/7',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 14, 'name' => 'Shell Recharge Tangkak', 'operator' => 'Shell Recharge',
                'address' => 'Lebuhraya Utara-Selatan, 84900 Tangkak, Johor',
                'picture' => 'https://images.unsplash.com/photo-1620712943543-bcc4688e7485?auto=format&fit=crop&q=80&w=1000',
                'latitude' => 2.2533, 'longitude' => 102.5333, 'operating_hours' => '24/7',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 15, 'name' => 'Skudai R&R (Southbound)', 'operator' => 'Gentari',
                'address' => 'North-South Expy, 81300 Skudai, Johor',
                'picture' => 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?auto=format&fit=crop&q=80&w=1000',
                'latitude' => 1.6300, 'longitude' => 103.6300, 'operating_hours' => '24/7',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 16, 'name' => 'Mid Valley Southkey JB', 'operator' => 'JomCharge',
                'address' => '1, Persiaran Southkey 1, Kota Southkey, 80150 Johor Bahru',
                'picture' => 'https://images.unsplash.com/photo-1593941707882-a5bba14938c7?auto=format&fit=crop&q=80&w=1000',
                'latitude' => 1.5000, 'longitude' => 103.7700, 'operating_hours' => '10:00 AM - 10:00 PM',
                'created_at' => now(), 'updated_at' => now(),
            ],

            // === EAST COAST ===
            [
                'id' => 17, 'name' => 'Genting Highlands Premium Outlets', 'operator' => 'JomCharge',
                'address' => 'KM13, 69000 Genting Highlands, Pahang',
                'picture' => 'https://images.unsplash.com/photo-1593941707882-a5bba14938c7?auto=format&fit=crop&q=80&w=1000',
                'latitude' => 3.4030, 'longitude' => 101.7820, 'operating_hours' => '10:00 AM - 10:00 PM',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 18, 'name' => 'Kuantan City Mall', 'operator' => 'ChargeEV',
                'address' => 'Jalan Putra Square 6, Putra Square, 25200 Kuantan, Pahang',
                'picture' => 'https://images.unsplash.com/photo-1593941707882-a5bba14938c7?auto=format&fit=crop&q=80&w=1000',
                'latitude' => 3.8167, 'longitude' => 103.3333, 'operating_hours' => '10:00 AM - 10:00 PM',
                'created_at' => now(), 'updated_at' => now(),
            ],
        ];

        Station::insert($stations);

        // ------------------------------------------------------------
        // 2. CHARGERS (Mixed status for testing AI routing)
        // ------------------------------------------------------------
        $chargers = [
            // --- STATION 1 (KLCC) ---
            ['station_id' => 1, 'connector_type' => 'Type 2', 'power_output' => 22.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 1.20, 'charge_point_id' => 'KLCC-01'],
            ['station_id' => 1, 'connector_type' => 'Type 2', 'power_output' => 11.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 1.00, 'charge_point_id' => 'KLCC-02'],

            // --- STATION 2 (Pavilion) - One Maintenance, One Occupied ---
            ['station_id' => 2, 'connector_type' => 'CCS2', 'power_output' => 250.00, 'status' => Charger::STATUS_MAINTENANCE, 'operational_status' => Charger::OPERATIONAL_STATUS_UNDER_MAINTENANCE, 'fee' => 2.50, 'charge_point_id' => 'PAV-DC-01'],
            ['station_id' => 2, 'connector_type' => 'Type 2', 'power_output' => 22.00, 'status' => Charger::STATUS_OCCUPIED, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 1.00, 'charge_point_id' => 'PAV-AC-01'],

            // --- STATION 3 (Mid Valley) ---
            ['station_id' => 3, 'connector_type' => 'CCS2', 'power_output' => 50.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 1.80, 'charge_point_id' => 'MV-DC-01'],
            ['station_id' => 3, 'connector_type' => 'CCS2', 'power_output' => 50.00, 'status' => Charger::STATUS_UNAVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_NOT_OPERATIONAL, 'fee' => 1.80, 'charge_point_id' => 'MV-DC-02'],
            ['station_id' => 3, 'connector_type' => 'Type 2', 'power_output' => 22.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 1.20, 'charge_point_id' => 'MV-AC-01'],

            // --- STATION 4 (TAR UMT) ---
            ['station_id' => 4, 'connector_type' => 'Type 2', 'power_output' => 7.40, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 0.80, 'charge_point_id' => 'TAR-01'],
            ['station_id' => 4, 'connector_type' => 'Type 2', 'power_output' => 7.40, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 0.80, 'charge_point_id' => 'TAR-02'],

            // --- STATION 5 (Sunway Pyramid) ---
            ['station_id' => 5, 'connector_type' => 'CCS2', 'power_output' => 60.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 1.50, 'charge_point_id' => 'SP-DC-01'],
            ['station_id' => 5, 'connector_type' => 'Type 2', 'power_output' => 22.00, 'status' => Charger::STATUS_OCCUPIED, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 1.00, 'charge_point_id' => 'SP-AC-01'],

            // --- STATION 6 (IOI City Mall) - Super Fast ---
            ['station_id' => 6, 'connector_type' => 'CCS2', 'power_output' => 120.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 2.00, 'charge_point_id' => 'IOI-DC-01'],
            ['station_id' => 6, 'connector_type' => 'CCS2', 'power_output' => 120.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 2.00, 'charge_point_id' => 'IOI-DC-02'],

            // --- STATION 7 (Tapah R&R) - CRITICAL MIDPOINT ---
            ['station_id' => 7, 'connector_type' => 'CCS2', 'power_output' => 180.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 2.20, 'charge_point_id' => 'TAPAH-DC-01'],
            ['station_id' => 7, 'connector_type' => 'CCS2', 'power_output' => 180.00, 'status' => Charger::STATUS_OCCUPIED, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 2.20, 'charge_point_id' => 'TAPAH-DC-02'],

            // --- STATION 8 (Simpang Pulai) ---
            ['station_id' => 8, 'connector_type' => 'CCS2', 'power_output' => 50.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 1.50, 'charge_point_id' => 'SPULAI-DC-01'],

            // --- STATION 9 (Ipoh XPark) ---
            ['station_id' => 9, 'connector_type' => 'CCS2', 'power_output' => 60.00, 'status' => Charger::STATUS_OCCUPIED, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 1.60, 'charge_point_id' => 'IPOH-DC-01'],
            ['station_id' => 9, 'connector_type' => 'Type 2', 'power_output' => 22.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 1.00, 'charge_point_id' => 'IPOH-AC-01'],

            // --- STATION 10 (Gurney Plaza) ---
            ['station_id' => 10, 'connector_type' => 'CCS2', 'power_output' => 50.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 1.50, 'charge_point_id' => 'GURNEY-DC-01'],
            ['station_id' => 10, 'connector_type' => 'Type 2', 'power_output' => 22.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 1.00, 'charge_point_id' => 'GURNEY-AC-01'],

            // --- STATION 11 (IKEA Batu Kawan) ---
            ['station_id' => 11, 'connector_type' => 'CCS2', 'power_output' => 60.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 1.60, 'charge_point_id' => 'IKEA-DC-01'],

            // --- STATION 12 (Seremban R&R) ---
            ['station_id' => 12, 'connector_type' => 'CCS2', 'power_output' => 180.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 2.20, 'charge_point_id' => 'SER-DC-01'],
            ['station_id' => 12, 'connector_type' => 'CCS2', 'power_output' => 180.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 2.20, 'charge_point_id' => 'SER-DC-02'],

            // --- STATION 13 (Ayer Keroh) ---
            ['station_id' => 13, 'connector_type' => 'CCS2', 'power_output' => 50.00, 'status' => Charger::STATUS_OCCUPIED, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 1.50, 'charge_point_id' => 'AK-DC-01'],

            // --- STATION 14 (Tangkak) ---
            ['station_id' => 14, 'connector_type' => 'CCS2', 'power_output' => 180.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 2.20, 'charge_point_id' => 'TANGKAK-DC-01'],

            // --- STATION 15 (Skudai) ---
            ['station_id' => 15, 'connector_type' => 'CCS2', 'power_output' => 120.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 2.00, 'charge_point_id' => 'SKUDAI-DC-01'],

            // --- STATION 16 (Mid Valley JB) ---
            ['station_id' => 16, 'connector_type' => 'Type 2', 'power_output' => 11.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 1.00, 'charge_point_id' => 'MVJB-AC-01'],

            // --- STATION 17 (Genting) ---
            ['station_id' => 17, 'connector_type' => 'CCS2', 'power_output' => 120.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 2.00, 'charge_point_id' => 'GENTING-DC-01'],
            ['station_id' => 17, 'connector_type' => 'Type 2', 'power_output' => 22.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 1.20, 'charge_point_id' => 'GENTING-AC-01'],

            // --- STATION 18 (Kuantan) ---
            ['station_id' => 18, 'connector_type' => 'CCS2', 'power_output' => 60.00, 'status' => Charger::STATUS_AVAILABLE, 'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL, 'fee' => 1.60, 'charge_point_id' => 'KUANTAN-DC-01'],
        ];

        // Fill in default values for all chargers to avoid repetition
        foreach ($chargers as &$charger) {
            $charger['model'] = $charger['model'] ?? 'Generic-EV-Charger';
            $charger['vendor'] = $charger['vendor'] ?? 'Generic Vendor';
            $charger['firmware_version'] = $charger['firmware_version'] ?? '1.0';
            $charger['endpoint'] = $charger['endpoint'] ?? 'ws://localhost:9000/ocpp/' . $charger['charge_point_id'];
            
            // Randomize analytics data
            $charger['last_maintenance'] = now()->subDays(rand(1, 100));
            $charger['ambient_temp'] = rand(25, 35) + (rand(0, 10) / 10);
            $charger['avg_peak_temp'] = rand(40, 70) + (rand(0, 10) / 10);
            $charger['voltage_instability'] = rand(0, 5) / 100;
            $charger['error_rate'] = rand(0, 2) / 100;
            $charger['sessions_today'] = rand(0, 20);
            $charger['created_at'] = now();
            $charger['updated_at'] = now();
        }

        Charger::insert($chargers);

        // Reset PostgreSQL sequences to prevent duplicate key errors in future inserts
        DB::statement("SELECT setval('stations_id_seq', (SELECT MAX(id) FROM stations))");
        DB::statement("SELECT setval('chargers_id_seq', (SELECT MAX(id) FROM chargers))");
        
        $this->command->info("✅ Highway Network Seeded: 18 Stations & " . count($chargers) . " Chargers.");
    }
}