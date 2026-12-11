<?php

namespace App\Services\V1;

use App\Models\Vehicle;
use App\Models\VehicleBrand;
use App\Models\VehicleModel;
use App\Models\Member;
use Illuminate\Support\Facades\DB;

class VehicleService
{
    public function getAllVehicles()
    {
        return Vehicle::with('model.brand')->get();
    }

    public function getAllBrands()
    {
        return VehicleBrand::orderBy('name', 'asc')->get();
    }

    public function getModelsByBrand($brandId)
    {
        return VehicleModel::where('vehicle_brand_id', $brandId)
            ->orderBy('name', 'asc')
            ->get();
    }

    public function createVehicle($memberId, $data): Vehicle
    {
        return DB::transaction(function () use ($memberId, $data) {
            Member::whereKey($memberId)->lockForUpdate()->firstOrFail();
            $isDefault = (bool) ($data['is_default'] ?? false);
            if ($isDefault) Vehicle::where('member_id', $memberId)->update(['is_default' => false]);
            return Vehicle::create([
                'member_id' => $memberId, 'model_id' => $data['model_id'],
                'license_plate' => $data['license_plate'], 'is_default' => $isDefault,
            ]);
        });
    }

    // 
    public function getVehiclesForMember($memberId)
    {
        return Vehicle::with(['model.brand'])
            ->where('member_id', $memberId)
            ->orderBy('is_default', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function setDefaultVehicle($memberId, $vehicleId)
    {
        return $this->updateVehicle($memberId, $vehicleId, ['is_default' => true]);
    }

    public function updateVehicle($memberId, $vehicleId, array $data): Vehicle
    {
        return DB::transaction(function () use ($memberId, $vehicleId, $data) {
            Member::whereKey($memberId)->lockForUpdate()->firstOrFail();
            // Verify ownership before changing the existing default.
            $vehicle = Vehicle::where('member_id', $memberId)->findOrFail($vehicleId);
            if ($data['is_default'] ?? false) Vehicle::where('member_id', $memberId)->update(['is_default' => false]);
            $vehicle->update($data);
            return $vehicle;
        });
    }

    public function delete($memberId, $vehicleId)
    {
        return DB::transaction(function () use ($memberId, $vehicleId) {
            Member::whereKey($memberId)->lockForUpdate()->firstOrFail();
            $vehicle = Vehicle::where('member_id', $memberId)->lockForUpdate()->findOrFail($vehicleId);
            // The database cascades vehicle deletion to trips; do not silently erase saved journeys.
            abort_if(\App\Models\Trip::where('vehicles_id', $vehicleId)->exists(), 409,
                'This vehicle has saved trips. Delete those trips first if you want to remove the vehicle.');
            $vehicle->delete();
            return true;
        });
    }
}
