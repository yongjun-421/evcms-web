<?php

namespace App\Services\Ocpp;

use App\Models\Charger;
use Illuminate\Support\Facades\Log;

class ChargerStatusService
{
    /**
     * Valid analytics status values
     */
    private const VALID_STATUSES = [
        'available',
        'maintenance',
        'unavailable',
        'offline'
    ];

    /**
     * Valid status transitions
     * Maps current status => allowed next statuses
     */
    private const VALID_TRANSITIONS = [
        'available' => ['maintenance', 'unavailable', 'offline'],
        'maintenance' => ['available', 'unavailable', 'offline'],
        'unavailable' => ['available', 'maintenance', 'offline'],
        'offline' => ['available', 'maintenance', 'unavailable']
    ];

    /**
     * Update charger analytics status
     *
     * @param int $chargerId
     * @param string $newStatus
     * @param string|null $reason
     * @return bool
     * @throws \InvalidArgumentException
     */
    public function updateStatus(int $chargerId, string $newStatus, ?string $reason = null): bool
    {
        // Normalize status to proper case
        $normalizedStatus = $this->normalizeStatus($newStatus);
        
        // Validate status value
        if (!in_array($normalizedStatus, self::VALID_STATUSES)) {
            throw new \InvalidArgumentException("Invalid status: {$newStatus}. Must be one of: " . implode(', ', self::VALID_STATUSES));
        }

        $charger = Charger::find($chargerId);

        if (!$charger) {
            Log::error("Charger not found", ['charger_id' => $chargerId]);
            return false;
        }

        $previousStatus = $charger->status;

        // Skip if status hasn't changed (case-insensitive comparison)
        if (strcasecmp($previousStatus ?? '', $normalizedStatus) === 0) {
            return true;
        }

        // Validate status transition
        if (!$this->isValidTransition($previousStatus, $normalizedStatus)) {
            Log::warning("Invalid status transition", [
                'charger_id' => $chargerId,
                'from' => $previousStatus,
                'to' => $normalizedStatus,
                'reason' => $reason
            ]);
            throw new \InvalidArgumentException("Invalid status transition from {$previousStatus} to {$normalizedStatus}");
        }

        // Update status
        $charger->status = $normalizedStatus;
        $charger->save();

        // Log status change
        $this->logStatusChange($charger, $previousStatus, $normalizedStatus, $reason);

        return true;
    }

    /**
     * Normalize status to proper case format
     *
     * @param string $status
     * @return string
     */
    private function normalizeStatus(string $status): string
    {
        // Find matching valid status (case-insensitive)
        foreach (self::VALID_STATUSES as $validStatus) {
            if (strcasecmp($status, $validStatus) === 0) {
                return $validStatus;
            }
        }
        
        // Return original if no match found (will fail validation)
        return $status;
    }

    /**
     * Check if status transition is valid
     *
     * @param string|null $currentStatus
     * @param string $newStatus
     * @return bool
     */
    private function isValidTransition(?string $currentStatus, string $newStatus): bool
    {
        // Allow any transition if current status is null (new charger)
        if ($currentStatus === null) {
            return true;
        }

        // Normalize current status for comparison
        $normalizedCurrent = $this->normalizeStatus($currentStatus);

        // Check if transition is allowed
        $allowedTransitions = self::VALID_TRANSITIONS[$normalizedCurrent] ?? [];
        return in_array($newStatus, $allowedTransitions);
    }

    /**
     * Log status change
     *
     * @param Charger $charger
     * @param string|null $previousStatus
     * @param string $newStatus
     * @param string|null $reason
     * @return void
     */
    private function logStatusChange(Charger $charger, ?string $previousStatus, string $newStatus, ?string $reason): void
    {
        Log::info("Charger status changed", [
            'charger_id' => $charger->id,
            'charge_point_id' => $charger->charge_point_id,
            'station_id' => $charger->station_id,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'reason' => $reason,
            'timestamp' => now()->toIso8601String()
        ]);
    }

    /**
     * Update charger operational status based on connection state
     * 
     * This method syncs operational_status with OCPP connection status while
     * respecting manual admin overrides (e.g., Under Maintenance).
     *
     * @param int $chargerId
     * @param bool $isConnected
     * @return bool
     */
    public function syncOperationalStatusWithConnection(int $chargerId, bool $isConnected): bool
    {
        $charger = Charger::find($chargerId);

        if (!$charger) {
            Log::error("Charger not found for operational status sync", ['charger_id' => $chargerId]);
            return false;
        }

        $currentOperationalStatus = $charger->operational_status;

        // Don't override manual maintenance status
        if ($currentOperationalStatus === 'under_maintenance') {
            Log::info("Skipping operational status sync - charger is under maintenance", [
                'charger_id' => $chargerId,
                'charge_point_id' => $charger->charge_point_id,
                'is_connected' => $isConnected
            ]);
            return true;
        }

        // Determine new operational status based on connection
        $newOperationalStatus = $isConnected ? 'operational' : 'not_operational';

        // Skip if status hasn't changed
        if ($currentOperationalStatus === $newOperationalStatus) {
            return true;
        }

        // Update operational status
        $charger->operational_status = $newOperationalStatus;
        $charger->save();

        Log::info("Charger operational status synced with connection", [
            'charger_id' => $charger->id,
            'charge_point_id' => $charger->charge_point_id,
            'previous_operational_status' => $currentOperationalStatus,
            'new_operational_status' => $newOperationalStatus,
            'is_connected' => $isConnected,
            'timestamp' => now()->toIso8601String()
        ]);

        return true;
    }
}
