<?php

namespace App\Services\Admin;

use App\Models\Charger;
use App\Models\Station;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Service for managing chargers
 * 
 * Handles business logic for charger CRUD operations including:
 * - Creating chargers and attaching them to stations
 * - Updating charger details
 * - Deleting chargers
 * - Updating operational status
 */
class ChargerService
{
    /**
     * Create a new charger and optionally attach it to a station
     *
     * @param array $data Charger data (station_id, connector_type, power_output, fee, endpoint, etc.)
     * @return Charger Created charger
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If station not found
     */
    public function createCharger(array $data): Charger
    {
        return DB::transaction(function () use ($data) {
            // Validate station exists if station_id is provided
            if (isset($data['station_id']) && $data['station_id'] !== null) {
                Station::findOrFail($data['station_id']);
            }

            // Set default operational status if not provided
            if (!isset($data['operational_status'])) {
                $data['operational_status'] = Charger::OPERATIONAL_STATUS_OPERATIONAL;
            }

            // Set default status if not provided
            if (!isset($data['status'])) {
                $data['status'] = Charger::STATUS_AVAILABLE;
            }

            // Create charger
            $charger = Charger::create($data);

            Log::info('Charger created successfully', [
                'charger_id' => $charger->id,
                'station_id' => $charger->station_id,
                'connector_type' => $charger->connector_type,
            ]);

            return $charger;
        });
    }

    /**
     * Update existing charger
     *
     * @param int $id Charger ID
     * @param array $data Updated charger data
     * @return Charger Updated charger
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If charger or station not found
     */
    public function updateCharger(int $id, array $data): Charger
    {
        return DB::transaction(function () use ($id, $data) {
            $charger = Charger::findOrFail($id);

            // Validate station exists if station_id is being updated
            if (isset($data['station_id']) && $data['station_id'] !== null && $data['station_id'] !== $charger->station_id) {
                Station::findOrFail($data['station_id']);
            }

            // Update charger
            $charger->update($data);

            Log::info('Charger updated successfully', [
                'charger_id' => $charger->id,
                'updated_fields' => array_keys($data),
            ]);

            return $charger->fresh();
        });
    }

    /**
     * Delete charger
     *
     * @param int $id Charger ID
     * @return bool True if deletion successful
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If charger not found
     */
    public function deleteCharger(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $charger = Charger::findOrFail($id);

            Log::info('Deleting charger', [
                'charger_id' => $charger->id,
                'station_id' => $charger->station_id,
            ]);

            return $charger->delete();
        });
    }

    /**
     * Update operational status of a charger
     *
     * @param int $id Charger ID
     * @param string $operationalStatus New operational status (Operational, Under Maintenance, Not Operational)
     * @return Charger Updated charger
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If charger not found
     * @throws \InvalidArgumentException If invalid operational status provided
     */
    public function updateOperationalStatus(int $id, string $operationalStatus): Charger
    {
        // Validate operational status
        $validStatuses = [
            Charger::OPERATIONAL_STATUS_OPERATIONAL,
            Charger::OPERATIONAL_STATUS_UNDER_MAINTENANCE,
            Charger::OPERATIONAL_STATUS_NOT_OPERATIONAL,
        ];

        if (!in_array($operationalStatus, $validStatuses)) {
            throw new \InvalidArgumentException("Invalid operational status: {$operationalStatus}");
        }

        return DB::transaction(function () use ($id, $operationalStatus) {
            $charger = Charger::findOrFail($id);

            $oldStatus = $charger->operational_status;
            $charger->operational_status = $operationalStatus;
            $charger->save();

            Log::info('Charger operational status updated', [
                'charger_id' => $charger->id,
                'old_status' => $oldStatus,
                'new_status' => $operationalStatus,
            ]);

            return $charger->fresh();
        });
    }
}
