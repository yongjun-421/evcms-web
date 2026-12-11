<?php

namespace Database\Seeders;

use App\Models\Station;
use App\Models\Charger;
use App\Models\OcppConnection;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OcppTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * Creates test data for OCPP testing:
     * - Test station
     * - Test charger with charge_point_id matching VCP configuration
     */
    public function run(): void
    {
        $this->command->info('Creating OCPP test data...');

        // Create a test station
        $station = Station::firstOrCreate(
            ['name' => 'Test Station for OCPP'],
            [
                'operator' => 'Test Operator',
                'address' => '123 Test Street, Test City',
                'picture' => 'default.jpg',
                'latitude' => 40.7128,
                'longitude' => -74.0060,
                'operating_hours' => '24/7',
            ]
        );

        $this->command->info("✓ Station: {$station->name} (ID: {$station->id})");

        // Create a test charger with charge_point_id matching VCP .env
        $charger = Charger::firstOrCreate(
            ['charge_point_id' => 'CP001'],
            [
                'station_id' => $station->id,
                'connector_type' => 'Type 2',
                'power_output' => 50.00,
                'status' => Charger::STATUS_AVAILABLE,
                'fee' => 0.50,
                'model' => 'VirtualChargePoint',
                'vendor' => 'Solidstudio',
                'firmware_version' => '1.0.0',
                'operational_status' => 'Operational',
            ]
        );

        $this->command->info("✓ Charger: {$charger->charge_point_id} (ID: {$charger->id})");
        $this->command->info("  Status: {$charger->status}");
        $this->command->info("  Station: {$charger->station->name}");

        // Check if OCPP connection exists
        $connection = OcppConnection::where('charge_point_id', 'CP001')->first();
        if ($connection) {
            $this->command->info("✓ OCPP Connection: {$connection->status}");
            $this->command->info("  Last Seen: {$connection->last_seen}");
        } else {
            $this->command->warn("⚠ No OCPP connection yet. Start the Virtual Charge Point to connect.");
        }

        $this->command->newLine();
        $this->command->info('=== Ready to Test! ===');
        $this->command->info("Run: php artisan ocpp:test-reset {$charger->id}");
    }
}
