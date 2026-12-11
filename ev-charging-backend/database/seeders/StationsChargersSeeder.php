<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Station;
use App\Models\Charger;

class StationsChargersSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Disable Constraints & Clear Data
        Schema::disableForeignKeyConstraints();
        
        // Use truncate to reset IDs to 1
        DB::table('chargers')->truncate();
        DB::table('stations')->truncate();
        
        Schema::enableForeignKeyConstraints();

        // ------------------------------------------------------------
        // 1. STATIONS 
        // ------------------------------------------------------------
        $stations = [
            [
                'id' => 1,
                'name' => 'Suria KLCC Charging Station',
                'operator' => 'JomCharge',
                'address' => 'Suria KLCC, Kuala Lumpur City Centre, 50088 Kuala Lumpur',
                'picture' => 'https://images.unsplash.com/photo-1461749280684-dccba630e2f6?ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&q=80&w=1169',
                'latitude' => 3.1585,
                'longitude' => 101.7121,
                'operating_hours' => '10:00 AM - 10:00 PM',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'name' => 'Pavilion Kuala Lumpur',
                'operator' => 'ChargeEV',
                'address' => '168, Bukit Bintang St, Bukit Bintang, 55100 Kuala Lumpur',
                'picture' => 'https://images.unsplash.com/photo-1461749280684-dccba630e2f6?ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&q=80&w=1169',
                'latitude' => 3.1498,
                'longitude' => 101.6932,
                'operating_hours' => '10:00 AM - 10:00 PM',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'name' => 'Mid Valley Megamall',
                'operator' => 'Gentari',
                'address' => 'Lingkaran Syed Putra, Mid Valley City, 59200 Kuala Lumpur',
                'picture' => 'https://images.unsplash.com/photo-1461749280684-dccba630e2f6?ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&q=80&w=1169',
                'latitude' => 3.1320,
                'longitude' => 101.6839,
                'operating_hours' => '24/7',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'name' => 'TAR UMT Kuala Lumpur',
                'operator' => 'Go-e',
                'address' => 'Jalan Genting Kelang, Setapak, 53300 Kuala Lumpur',
                'picture' => 'https://images.unsplash.com/photo-1461749280684-dccba630e2f6?ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&q=80&w=1169',
                'latitude' => 3.203692,
                'longitude' => 101.722439,
                'operating_hours' => '8:00 AM - 6:00 PM',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        // ------------------------------------------------------------
        // 2. CHARGERS (Updated with Predictive Maintenance Data)
        // Valid statuses: Use Charger::STATUS_* constants
        // ------------------------------------------------------------
        $chargers = [
            // --- STATION 1 (Suria KLCC)  ---
            [
                'station_id' => 1,
                'connector_type' => 'Type 2',
                'power_output' => 22.00,
                'status' => Charger::STATUS_AVAILABLE,
                'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL,
                'fee' => 1.20,
                'charge_point_id' => 'KLCC-CP-001',
                'endpoint' => 'ws://localhost:9000/ocpp/KLCC-CP-001',
                'model' => 'AC-22kW-Pro',
                'vendor' => 'JomCharge',
                'firmware_version' => '2.1.5',
                'last_maintenance' => now()->subDays(10),
                'ambient_temp' => 25.0, 'avg_peak_temp' => 35.0, 'voltage_instability' => 0.01, 'error_rate' => 0.0,
                'sessions_today' => 12,
                'avg_peak_temp_roll_mean_14d' => 35.0, 'voltage_instability_roll_mean_14d' => 0.01, 'error_rate_roll_mean_14d' => 0.0, 'sessions_today_roll_mean_14d' => 12.0,
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'station_id' => 1,
                'connector_type' => 'Type 2',
                'power_output' => 11.00,
                'status' => Charger::STATUS_AVAILABLE,
                'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL,
                'fee' => 1.00,
                'charge_point_id' => 'KLCC-CP-002',
                'endpoint' => 'ws://localhost:9000/ocpp/KLCC-CP-002',
                'model' => 'AC-11kW-Lite',
                'vendor' => 'JomCharge',
                'firmware_version' => '2.1.5',
                'last_maintenance' => now()->subDays(5),
                'ambient_temp' => 26.0, 'avg_peak_temp' => 40.0, 'voltage_instability' => 0.02, 'error_rate' => 0.0,
                'sessions_today' => 15,
                'avg_peak_temp_roll_mean_14d' => 40.0, 'voltage_instability_roll_mean_14d' => 0.02, 'error_rate_roll_mean_14d' => 0.0, 'sessions_today_roll_mean_14d' => 14.0,
                'created_at' => now(), 'updated_at' => now(),
            ],

            // --- STATION 2 (PAVILION)  ---
            [
                'station_id' => 2,
                'connector_type' => 'Type 2',
                'power_output' => 11.00,
                'status' => Charger::STATUS_MAINTENANCE,
                'operational_status' => Charger::OPERATIONAL_STATUS_UNDER_MAINTENANCE,
                'fee' => 1.00,
                'charge_point_id' => 'PAV-CP-001',
                'endpoint' => 'ws://localhost:9000/ocpp/PAV-CP-001',
                'model' => 'EV-Charger-11',
                'vendor' => 'ChargeEV',
                'firmware_version' => '1.8.2',
                'last_maintenance' => now()->subMonths(4),
                'ambient_temp' => 30.0, 'avg_peak_temp' => 98.0, 'voltage_instability' => 1.0, 'error_rate' => 0.45,
                'sessions_today' => 0, 
                'avg_peak_temp_roll_mean_14d' => 95.0, 'voltage_instability_roll_mean_14d' => 0.95, 'error_rate_roll_mean_14d' => 40.0, 'sessions_today_roll_mean_14d' => 2.0,
                'created_at' => now(), 'updated_at' => now(),
            ],

            // --- STATION 3 (MID VALLEY) ---
            [
                'station_id' => 3,
                'connector_type' => 'CCS/SAE',
                'power_output' => 50.00, // Higher power for DCFC
                'status' => Charger::STATUS_AVAILABLE,
                'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL,
                'fee' => 1.80,
                'charge_point_id' => 'MV-CP-001',
                'endpoint' => 'ws://localhost:9000/ocpp/MV-CP-001',
                'model' => 'DC-Fast-50',
                'vendor' => 'Gentari',
                'firmware_version' => '3.2.1',
                'last_maintenance' => now()->subMonths(2),
                'ambient_temp' => 28.0, 'avg_peak_temp' => 65.0, 'voltage_instability' => 0.3, 'error_rate' => 0.15,
                'sessions_today' => 6,
                'avg_peak_temp_roll_mean_14d' => 60.0, 'voltage_instability_roll_mean_14d' => 0.25, 'error_rate_roll_mean_14d' => 12.0, 'sessions_today_roll_mean_14d' => 8.0,
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'station_id' => 3,
                'connector_type' => 'CCS/SAE',
                'power_output' => 50.00,
                'status' => Charger::STATUS_UNAVAILABLE,
                'operational_status' => Charger::OPERATIONAL_STATUS_NOT_OPERATIONAL,
                'fee' => 1.80,
                'charge_point_id' => 'MV-CP-002',
                'endpoint' => 'ws://localhost:9000/ocpp/MV-CP-002',
                'model' => 'DC-Fast-50',
                'vendor' => 'Gentari',
                'firmware_version' => '3.1.8',
                'last_maintenance' => now()->subMonths(6),
                'ambient_temp' => 20.0, 'avg_peak_temp' => 20.0, 'voltage_instability' => 0.9, 'error_rate' => 0.50,
                'sessions_today' => 0,
                'avg_peak_temp_roll_mean_14d' => 20.0, 'voltage_instability_roll_mean_14d' => 0.9, 'error_rate_roll_mean_14d' => 45.0, 'sessions_today_roll_mean_14d' => 0.0,
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'station_id' => 3,
                'connector_type' => 'Type 2',
                'power_output' => 22.00,
                'status' => Charger::STATUS_AVAILABLE,
                'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL,
                'fee' => 1.20,
                'charge_point_id' => 'MV-CP-003',
                'endpoint' => 'ws://localhost:9000/ocpp/MV-CP-003',
                'model' => 'AC-22kW-Standard',
                'vendor' => 'Gentari',
                'firmware_version' => '3.2.1',
                'last_maintenance' => now()->subDays(1),
                'ambient_temp' => 24.0, 'avg_peak_temp' => 34.0, 'voltage_instability' => 0.01, 'error_rate' => 0.0, 
                'sessions_today' => 10,
                'avg_peak_temp_roll_mean_14d' => 34.0, 'voltage_instability_roll_mean_14d' => 0.01, 'error_rate_roll_mean_14d' => 0.0, 'sessions_today_roll_mean_14d' => 10.0,
                'created_at' => now(), 'updated_at' => now(),
            ],

            // --- STATION 4 (TAR UMT)  ---
            [
                'station_id' => 4,
                'connector_type' => 'Type 2',
                'power_output' => 7.40,
                'status' => Charger::STATUS_AVAILABLE,
                'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL,
                'fee' => 0.80,
                'charge_point_id' => 'TARUMT-CP-001',
                'endpoint' => 'ws://localhost:9000/ocpp/TARUMT-CP-001',
                'model' => 'AC-7.4kW-Basic',
                'vendor' => 'Go-e',
                'firmware_version' => '1.5.3',
                'last_maintenance' => now()->subDays(20),
                'ambient_temp' => 25.0, 'avg_peak_temp' => 30.0, 'voltage_instability' => 0.01, 'error_rate' => 0.0, 
                'sessions_today' => 5,
                'avg_peak_temp_roll_mean_14d' => 30.0, 'voltage_instability_roll_mean_14d' => 0.01, 'error_rate_roll_mean_14d' => 0.0, 'sessions_today_roll_mean_14d' => 5.0,
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'station_id' => 4,
                'connector_type' => 'Type 2',
                'power_output' => 7.40,
                'status' => Charger::STATUS_AVAILABLE,
                'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL,
                'fee' => 0.80,
                'charge_point_id' => 'TARUMT-CP-002',
                'endpoint' => 'ws://localhost:9000/ocpp/TARUMT-CP-002',
                'model' => 'AC-7.4kW-Basic',
                'vendor' => 'Go-e',
                'firmware_version' => '1.5.3',
                'last_maintenance' => now()->subDays(20),
                'ambient_temp' => 25.0, 'avg_peak_temp' => 31.0, 'voltage_instability' => 0.01, 'error_rate' => 0.0, 
                'sessions_today' => 4,
                'avg_peak_temp_roll_mean_14d' => 31.0, 'voltage_instability_roll_mean_14d' => 0.01, 'error_rate_roll_mean_14d' => 0.0, 'sessions_today_roll_mean_14d' => 4.0,
                'created_at' => now(), 'updated_at' => now(),
            ],
        ];

        Station::insert($stations);
        Charger::insert($chargers);

        // ------------------------------------------------------------
        // 3. UNATTACHED CHARGERS (for testing attachment feature)
        // ------------------------------------------------------------
        $unattachedChargers = [
            [
                'station_id' => null, // Unattached
                'connector_type' => 'Type 2',
                'power_output' => 22.00,
                'status' => Charger::STATUS_AVAILABLE,
                'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL,
                'fee' => 1.20,
                'charge_point_id' => 'UNATTACHED-001',
                'endpoint' => 'ws://localhost:9000/ocpp/UNATTACHED-001',
                'model' => 'Model-A',
                'vendor' => 'ChargePoint',
                'firmware_version' => '1.0.0',
                'last_maintenance' => now()->subDays(30),
                'ambient_temp' => 25.0, 'avg_peak_temp' => 30.0, 'voltage_instability' => 0.01, 'error_rate' => 0.0,
                'sessions_today' => 0,
                'avg_peak_temp_roll_mean_14d' => 30.0, 'voltage_instability_roll_mean_14d' => 0.01, 'error_rate_roll_mean_14d' => 0.0, 'sessions_today_roll_mean_14d' => 0.0,
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'station_id' => null, // Unattached
                'connector_type' => 'CCS/SAE',
                'power_output' => 50.00,
                'status' => Charger::STATUS_AVAILABLE,
                'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL,
                'fee' => 1.80,
                'charge_point_id' => 'UNATTACHED-002',
                'endpoint' => 'ws://localhost:9000/ocpp/UNATTACHED-002',
                'model' => 'Model-B',
                'vendor' => 'ABB',
                'firmware_version' => '2.1.0',
                'last_maintenance' => now()->subDays(15),
                'ambient_temp' => 24.0, 'avg_peak_temp' => 35.0, 'voltage_instability' => 0.02, 'error_rate' => 0.0,
                'sessions_today' => 0,
                'avg_peak_temp_roll_mean_14d' => 35.0, 'voltage_instability_roll_mean_14d' => 0.02, 'error_rate_roll_mean_14d' => 0.0, 'sessions_today_roll_mean_14d' => 0.0,
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'station_id' => null, // Unattached
                'connector_type' => 'CHAdeMO',
                'power_output' => 50.00,
                'status' => Charger::STATUS_AVAILABLE,
                'operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL,
                'fee' => 1.50,
                'charge_point_id' => 'UNATTACHED-003',
                'endpoint' => 'ws://localhost:9000/ocpp/UNATTACHED-003',
                'model' => 'Model-C',
                'vendor' => 'Tesla',
                'firmware_version' => '3.0.1',
                'last_maintenance' => now()->subDays(20),
                'ambient_temp' => 26.0, 'avg_peak_temp' => 32.0, 'voltage_instability' => 0.01, 'error_rate' => 0.0,
                'sessions_today' => 0,
                'avg_peak_temp_roll_mean_14d' => 32.0, 'voltage_instability_roll_mean_14d' => 0.01, 'error_rate_roll_mean_14d' => 0.0, 'sessions_today_roll_mean_14d' => 0.0,
                'created_at' => now(), 'updated_at' => now(),
            ],
        ];

        Charger::insert($unattachedChargers);

        // Reset PostgreSQL sequences to prevent duplicate key errors
        DB::statement("SELECT setval('stations_id_seq', (SELECT MAX(id) FROM stations))");
        DB::statement("SELECT setval('chargers_id_seq', (SELECT MAX(id) FROM chargers))");
    }
}