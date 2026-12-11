<?php

namespace App\Console\Commands;

use App\Models\{VehicleBrand, VehicleModel};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PrepareMobileDemoVehicles extends Command
{
    protected $signature = 'mobile:prepare-demo-vehicles';
    protected $description = 'Add clearly fictional vehicle models to the local mobile demo catalog';

    public function handle(): int
    {
        if (!app()->environment('local') || DB::connection()->getDatabaseName() !== 'evcms_local') {
            $this->error('This command is only for the local evcms_local demo database.');
            return self::FAILURE;
        }
        DB::transaction(function () {
            $brand = VehicleBrand::firstOrCreate(['name' => 'FYP Demo (simulated)']);
            foreach ([['Demo Compact 40', 40, 'Type 2'], ['Demo Touring 60', 60, 'CCS2']] as [$name, $capacity, $connector]) {
                VehicleModel::firstOrCreate(['vehicle_brand_id' => $brand->id, 'name' => $name], [
                    'year' => 2026, 'battery_capacity' => $capacity, 'connector_type' => $connector,
                ]);
            }
        });
        $this->info('Two fictional demo models are available in Add Vehicle. No member vehicles were created or changed.');
        return self::SUCCESS;
    }
}
