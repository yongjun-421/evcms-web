<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\VehicleBrand;
use App\Models\VehicleModel;
use App\Models\Member;
use App\Models\Vehicle;

class VehicleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create brands if they don't exist (using firstOrCreate to avoid duplicates)
        $brandsData = [
            [
                'name' => 'Tesla',
                'logo_url' => 'https://www.tesla.com/sites/default/files/favicon.ico',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'BMW',
                'logo_url' => 'https://www.bmw.com/etc/designs/bmwcom/favicon.ico',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Mercedes-Benz',
                'logo_url' => 'https://www.mercedes-benz.com/favicon.ico',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'BYD',
                'logo_url' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Hyundai',
                'logo_url' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        $createdCount = 0;
        foreach ($brandsData as $brandData) {
            $brand = VehicleBrand::where('name', $brandData['name'])->first();
            if (!$brand) {
                VehicleBrand::create([
                    'name' => $brandData['name'],
                    'logo_url' => $brandData['logo_url'],
                ]);
                $createdCount++;
            }
        }
        $this->command->info("Ensured " . count($brandsData) . " vehicle brands exist. Created {$createdCount} new ones.");

        // Get brands for model creation
        $tesla = VehicleBrand::where('name', 'Tesla')->first();
        $bmw = VehicleBrand::where('name', 'BMW')->first();
        $mercedes = VehicleBrand::where('name', 'Mercedes-Benz')->first();
        $byd = VehicleBrand::where('name', 'BYD')->first();
        $hyundai = VehicleBrand::where('name', 'Hyundai')->first();

        // Create models if they don't exist (using firstOrCreate to avoid duplicates)
        $models = [
                // Tesla Models
            [
                    'vehicle_brand_id' => $tesla->id,
                'name' => 'Model 3',
                    'year' => 2023,
                'image_url' => null,
                'connector_type' => 'Type 2',
                'battery_capacity' => 75.0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                    'vehicle_brand_id' => $tesla->id,
                'name' => 'Model Y',
                    'year' => 2023,
                'image_url' => null,
                'connector_type' => 'Type 2',
                'battery_capacity' => 75.0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                    'vehicle_brand_id' => $tesla->id,
                'name' => 'Model S',
                    'year' => 2022,
                'image_url' => null,
                'connector_type' => 'Type 2',
                'battery_capacity' => 100.0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                    'vehicle_brand_id' => $tesla->id,
                    'name' => 'Model X',
                    'year' => 2023,
                    'image_url' => null,
                    'connector_type' => 'Type 2',
                    'battery_capacity' => 100.0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                // BMW Models
                [
                    'vehicle_brand_id' => $bmw->id,
                'name' => 'i4',
                    'year' => 2023,
                'image_url' => null,
                'connector_type' => 'CCS',
                'battery_capacity' => 83.9,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                    'vehicle_brand_id' => $bmw->id,
                'name' => 'iX',
                    'year' => 2023,
                'image_url' => null,
                'connector_type' => 'CCS',
                'battery_capacity' => 111.5,
                'created_at' => now(),
                'updated_at' => now(),
            ],
                [
                    'vehicle_brand_id' => $bmw->id,
                    'name' => 'iX3',
                    'year' => 2023,
                    'image_url' => null,
                    'connector_type' => 'CCS',
                    'battery_capacity' => 80.0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                // Mercedes-Benz Models
                [
                    'vehicle_brand_id' => $mercedes->id,
                    'name' => 'EQS',
                    'year' => 2023,
                    'image_url' => null,
                    'connector_type' => 'CCS',
                    'battery_capacity' => 107.8,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'vehicle_brand_id' => $mercedes->id,
                    'name' => 'EQE',
                    'year' => 2023,
                    'image_url' => null,
                    'connector_type' => 'CCS',
                    'battery_capacity' => 90.6,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                // BYD Models
                [
                    'vehicle_brand_id' => $byd->id,
                    'name' => 'Atto 3',
                    'year' => 2023,
                    'image_url' => null,
                    'connector_type' => 'Type 2',
                    'battery_capacity' => 60.48,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'vehicle_brand_id' => $byd->id,
                    'name' => 'Dolphin',
                    'year' => 2023,
                    'image_url' => null,
                    'connector_type' => 'Type 2',
                    'battery_capacity' => 44.9,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                // Hyundai Models
                [
                    'vehicle_brand_id' => $hyundai->id,
                    'name' => 'IONIQ 5',
                    'year' => 2023,
                    'image_url' => null,
                    'connector_type' => 'CCS',
                    'battery_capacity' => 77.4,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'vehicle_brand_id' => $hyundai->id,
                    'name' => 'IONIQ 6',
                    'year' => 2023,
                    'image_url' => null,
                    'connector_type' => 'CCS',
                    'battery_capacity' => 77.4,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ];

        foreach ($models as $modelData) {
            VehicleModel::firstOrCreate(
                [
                    'vehicle_brand_id' => $modelData['vehicle_brand_id'],
                    'name' => $modelData['name'],
                    'year' => $modelData['year']
                ],
                $modelData
            );
        }
        $this->command->info('Ensured ' . count($models) . ' vehicle models exist.');

        // Create vehicles for existing members
        $members = Member::all();
        $models = VehicleModel::all();

        if ($members->count() === 0) {
            $this->command->warn('No members found. Please run MemberSeeder first.');
            return;
        }

        if ($models->count() === 0) {
            $this->command->warn('No vehicle models found.');
            return;
        }

        // Create vehicles for members who don't have one yet
        $licensePlates = ['ABC1234', 'DEF5678', 'GHI9012', 'JKL3456', 'MNO7890', 'PQR1234', 'STU5678', 'VWX9012', 'YZA3456', 'BCD7890', 'EFG1234', 'HIJ5678', 'KLM9012', 'NOP3456', 'QRS7890'];
        $existingPlates = Vehicle::pluck('license_plate')->toArray();
        $availablePlates = array_diff($licensePlates, $existingPlates);
        
        // Create vehicles for members who don't have one
        $membersWithoutVehicles = $members->filter(function ($member) {
            return Vehicle::where('member_id', $member->id)->count() === 0;
        })->take(10);

        $vehiclesCreated = 0;
        foreach ($membersWithoutVehicles as $index => $member) {
            // Get a random model
            $model = $models->random();

            // Generate unique license plate
            do {
                if (!empty($availablePlates)) {
                    $plate = array_shift($availablePlates);
                } else {
                    // Generate random plate if we run out
                    $plate = strtoupper(substr(md5(uniqid() . $member->id), 0, 3)) . rand(1000, 9999);
                }
            } while (in_array($plate, $existingPlates) || Vehicle::where('license_plate', $plate)->exists());

            $existingPlates[] = $plate;

            Vehicle::create([
                'member_id' => $member->id,
                'model_id' => $model->id,
                'license_plate' => $plate,
                'is_default' => Vehicle::where('member_id', $member->id)->count() === 0, // First vehicle is default
                'created_at' => now()->subDays(rand(1, 365)),
                'updated_at' => now()->subDays(rand(1, 365)),
            ]);

            $vehiclesCreated++;
        }

        if ($vehiclesCreated > 0) {
            $this->command->info("Created {$vehiclesCreated} vehicles for members.");
        } else {
            $this->command->info('All members already have vehicles.');
        }
    }
}
