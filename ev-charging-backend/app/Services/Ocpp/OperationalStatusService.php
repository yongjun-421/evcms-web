<?php

namespace App\Services\Ocpp;

use App\Models\Charger;
use Illuminate\Support\Facades\Log;

/**
 * Operational Status Service
 * 
 * Manages the operational_status field on chargers, coordinating between
 * OCPP connection status and manual admin updates (e.g., maintenance).
 */
class OperationalStatusService
{
    /**
     * Valid operational status values
     */
    private const VALID_OPERATIONAL_STATUSES = [
        'Operational',
        'Under Maintenance',
        'Not Operational'
    ];

    /**
     * Update charger operational status
     * 
     * This method updates the operational_status field and logs the change.
     * It should be used for manual admin updates (e.g., maintenance operations).
     *
     * @param int $chargerId
     * @param string $newStatus
     * @param string|null $reason
     * @return bool
     * @throws \InvalidArgumentException
     */
    public function updateOperationalStatus(int $chargerId, string $newStatus, ?string $reason = null): bool
    {
        // Validate status value
        if (!in_array($newStatus, self::VALID_OPERATIONAL_STATUSES)) {
            throw new \InvalidArgumentException(
                "Invalid operational status: {$newStatus}. Must be one of: " . 
                implode(', ', self::VALID_OPERATIONAL_STATUSES)
            );
        }

        $charger = Charger::find($chargerId);

        if (!$charger) {
            Log::error("Charger not found for operational status update", ['charger_id' => $chargerId]);
            return false;
        }

        $previousStatus = $charger->operational_status;

        // Skip if status hasn't changed
        if ($previousStatus === $newStatus) {
            return true;
        }

        // Update operational status
        $charger->operational_status = $newStatus;
        $charger->save();

        // Log status change
        Log::info("Charger operational status updated", [
            'charger_id' => $charger->id,
            'charge_point_id' => $charger->charge_point_id,
            'station_id' => $charger->station_id,
            'previous_operational_status' => $previousStatus,
            'new_operational_status' => $newStatus,
            'reason' => $reason,
            'timestamp' => now()->toIso8601String()
        ]);

        return true;
    }

    /**
     * Set charger to Under Maintenance status
     * 
     * Called when maintenance begins (scheduled or in-progress).
     *
     * @param int $chargerId
     * @param string|null $reason
     * @return bool
     */
    public function setUnderMaintenance(int $chargerId, ?string $reason = null): bool
    {
        return $this->updateOperationalStatus($chargerId, 'Under Maintenance', $reason);
    }

    /**
     * Set charger to Operational status
     * 
     * Called when maintenance is completed or charger is restored to service.
     *
     * @param int $chargerId
     * @param string|null $reason
     * @return bool
     */
    public function setOperational(int $chargerId, ?string $reason = null): bool
    {
        return $this->updateOperationalStatus($chargerId, 'Operational', $reason);
    }

    /**
     * Set charger to Not Operational status
     * 
     * Called when charger is taken out of service.
     *
     * @param int $chargerId
     * @param string|null $reason
     * @return bool
     */
    public function setNotOperational(int $chargerId, ?string $reason = null): bool
    {
        return $this->updateOperationalStatus($chargerId, 'Not Operational', $reason);
    }

    /**
     * Check if operational status can be auto-synced with connection
     * 
     * Returns false if charger is under maintenance (manual override).
     *
     * @param int $chargerId
     * @return bool
     */
    public function canAutoSync(int $chargerId): bool
    {
        $charger = Charger::find($chargerId);

        if (!$charger) {
            return false;
        }

        // Don't auto-sync if under maintenance
        return $charger->operational_status !== 'Under Maintenance';
    }
}
