<?php

namespace App\Services\Ocpp;

use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\Member;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ChargingSessionService
{
    /**
     * Create a new ChargingSessionService instance
     *
     * @param NotificationService $notificationService
     * @param ChargerStatusService $statusService
     */
    public function __construct(
        private NotificationService $notificationService,
        private ChargerStatusService $statusService
    ) {}

    /**
     * Start a new charging session
     *
     * @param Charger $charger
     * @param string $transactionId
     * @param string|null $idToken
     * @param array $payload
     * @return ChargingSession
     */
    public function startSession(Charger $charger, string $transactionId, ?string $idToken, array $payload): ChargingSession
    {
        // Find member by ID token (RFID, mobile app token, etc.)
        $member = $this->findMemberByIdToken($idToken);

        // Extract initial meter values from payload (VCP sends initial SOC in Started event)
        $meterValues = $payload['meterValue'][0]['sampledValue'] ?? [];
        $initialSoc = $this->extractMeterValue($meterValues, 'SoC');

        // Try to find vehicle_id from pending command metadata (for remote starts from mobile app)
        $vehicleId = null;
        $remoteStartId = $payload['transactionInfo']['remoteStartId'] ?? null;
        if ($remoteStartId) {
            $pendingCommand = \App\Models\OcppPendingCommand::where('charge_point_id', $charger->charge_point_id)
                ->where('command', 'RequestStartTransaction')
                ->whereJsonContains('payload->remoteStartId', $remoteStartId)
                ->where('status', '!=', 'failed')
                ->first();
            
            if ($pendingCommand && isset($pendingCommand->metadata['vehicle_id'])) {
                $vehicleId = $pendingCommand->metadata['vehicle_id'];
            }
        }

        // Create charging session record with all OCPP fields
        $session = ChargingSession::create([
            'transaction_id' => $transactionId,
            'charger_id' => $charger->id,
            'member_id' => $member?->id,
            'vehicle_id' => $vehicleId,
            'evse_id' => $payload['evse']['id'] ?? null,
            'connector_id' => $payload['evse']['connectorId'] ?? null,
            'id_token' => $idToken,
            'start_time' => now(),
            'status' => 'active',
            'energy_consumed' => 0,
            'charging_percentage' => $initialSoc > 0 ? $initialSoc : null,
            'start_battery_percent' => $initialSoc > 0 ? round($initialSoc) : null,
            'cost' => 0,
        ]);

        // Update charger status to "In Use"
        $this->statusService->updateStatus($charger->id, 'unavailable', 'Charging session started');

        // Call notification service
        $this->notificationService->sendSessionStarted($session);

        Log::info("Charging session started", [
            'session_id' => $session->id,
            'transaction_id' => $transactionId,
            'charger_id' => $charger->id,
            'member_id' => $member?->id,
            'vehicle_id' => $vehicleId,
            'evse_id' => $session->evse_id,
            'connector_id' => $session->connector_id,
            'initial_soc' => $initialSoc
        ]);

        return $session;
    }

    /**
     * Update session with meter values
     *
     * @param string $transactionId
     * @param array $payload
     * @return void
     */
    public function updateSession(string $transactionId, array $payload): void
    {
        // Find the session by transaction ID
        $session = ChargingSession::where('transaction_id', $transactionId)->first();

        if (!$session) {
            Log::warning("Session not found for transaction", ['transaction_id' => $transactionId]);
            return;
        }

        // Extract meter values from payload
        $meterValues = $payload['meterValue'][0]['sampledValue'] ?? [];
        
        // Extract energy, SoC, and power from meter values
        $energyConsumed = $this->extractMeterValue($meterValues, 'Energy.Active.Import.Register');
        $soc = $this->extractMeterValue($meterValues, 'SoC');
        $power = $this->extractMeterValue($meterValues, 'Power.Active.Import');

        // Calculate cost using dedicated method
        $cost = $this->calculateCost($energyConsumed, $session->charger);

        // Calculate estimated completion time
        $estimatedCompletion = $this->calculateETA($soc, $power);

        // Update session record
        $session->update([
            'energy_consumed' => $energyConsumed,
            'charging_percentage' => $soc,
            'cost' => $cost,
            'estimated_completion_time' => $estimatedCompletion,
        ]);

        // Call notification service for progress
        $this->notificationService->sendSessionProgress($session);

        Log::info("Charging session updated", [
            'session_id' => $session->id,
            'transaction_id' => $transactionId,
            'energy_consumed' => $energyConsumed,
            'charging_percentage' => $soc,
            'cost' => $cost,
            'estimated_completion_time' => $estimatedCompletion?->toIso8601String()
        ]);
    }

    /**
     * End a charging session
     *
     * @param string $transactionId
     * @param array $payload
     * @return void
     */
    public function endSession(string $transactionId, array $payload): void
    {
        // Find the session by transaction ID
        $session = ChargingSession::where('transaction_id', $transactionId)->first();

        if (!$session) {
            Log::warning("Session not found for transaction end", ['transaction_id' => $transactionId]);
            return;
        }

        // Extract final meter values from payload
        $meterValues = $payload['meterValue'][0]['sampledValue'] ?? [];
        $finalEnergy = $this->extractMeterValue($meterValues, 'Energy.Active.Import.Register');
        $finalSoc = $this->extractMeterValue($meterValues, 'SoC');

        // Calculate final cost using dedicated method
        $finalCost = $this->calculateCost($finalEnergy, $session->charger);

        // Update session with end time and status
        $session->update([
            'end_time' => now(),
            'energy_consumed' => $finalEnergy,
            'charging_percentage' => $finalSoc > 0 ? $finalSoc : $session->charging_percentage,
            'end_battery_percent' => $finalSoc > 0 ? round($finalSoc) : null,
            'cost' => $finalCost,
            'status' => 'completed',
        ]);

        // Update charger status to "available"
        $this->statusService->updateStatus($session->charger_id, 'available', 'Charging session ended');

        // Call notification service for completion
        $this->notificationService->sendSessionCompleted($session);

        Log::info("Charging session completed", [
            'session_id' => $session->id,
            'transaction_id' => $transactionId,
            'charger_id' => $session->charger_id,
            'energy_consumed' => $finalEnergy,
            'start_battery_percent' => $session->start_battery_percent,
            'end_battery_percent' => $finalSoc > 0 ? round($finalSoc) : null,
            'cost' => $finalCost,
            'duration_minutes' => $session->start_time->diffInMinutes($session->end_time)
        ]);
    }

    /**
     * Calculate cost based on energy consumed and charger fee
     * 
     * Requirements: 11.1, 11.2, 11.3, 11.4, 11.5
     *
     * @param float $energyConsumed Energy consumed in kWh
     * @param Charger $charger The charger being used
     * @return float Calculated cost rounded to 2 decimal places
     */
    private function calculateCost(float $energyConsumed, Charger $charger): float
    {
        // Retrieve charger fee from database (Requirement 11.1)
        $fee = $charger->fee ?? 0;

        // Handle zero fee case (Requirement 11.5)
        if ($fee == 0) {
            return 0.00;
        }

        // Calculate cost as energy * fee (Requirement 11.2, 11.3)
        $cost = $energyConsumed * $fee;

        // Round to 2 decimal places (Requirement 11.4)
        return round($cost, 2);
    }

    /**
     * Extract meter value from OCPP sampled values array
     *
     * @param array $sampledValues
     * @param string $measurand
     * @return float
     */
    private function extractMeterValue(array $sampledValues, string $measurand): float
    {
        foreach ($sampledValues as $sample) {
            // Check if measurand matches
            if (($sample['measurand'] ?? '') === $measurand) {
                return (float) ($sample['value'] ?? 0);
            }
            
            // If measurand is not specified and we're looking for energy,
            // assume the value is energy (common in simplified implementations)
            if (!isset($sample['measurand']) && $measurand === 'Energy.Active.Import.Register') {
                return (float) ($sample['value'] ?? 0);
            }
        }
        return 0;
    }

    /**
     * Calculate estimated completion time based on SoC and power
     *
     * @param float|null $soc
     * @param float|null $power
     * @return Carbon|null
     */
    private function calculateETA(?float $soc, ?float $power): ?Carbon
    {
        // Return null if we don't have both SoC and power, or if power is zero/negative
        if (!$soc || !$power || $power <= 0) {
            return null;
        }

        // If already at 100%, no time remaining
        if ($soc >= 100) {
            return now();
        }

        // Calculate remaining percentage to charge
        $remainingPercent = 100 - $soc;

        // Rough estimate: assume a typical EV battery capacity of 60 kWh
        // This is a simplified calculation - in reality, battery capacity varies
        // Hours remaining = (remaining % / 100) * (battery capacity / current power)
        $estimatedBatteryCapacity = 60; // kWh - typical EV battery
        $remainingEnergy = ($remainingPercent / 100) * $estimatedBatteryCapacity;
        $hoursRemaining = $remainingEnergy / $power;

        return now()->addHours($hoursRemaining);
    }

    /**
     * Find member by ID token
     * 
     * Only accepts integer member IDs (e.g., "123")
     *
     * @param string|null $idToken The member ID as a string
     * @return Member|null
     */
    private function findMemberByIdToken(?string $idToken): ?Member
    {
        if (!$idToken) {
            return null;
        }

        // Only accept plain integer member IDs
        if (ctype_digit($idToken)) {
            $memberId = (int) $idToken;
            return Member::find($memberId);
        }

        Log::warning("Invalid ID token format - only integer member IDs are accepted", [
            'id_token' => $idToken
        ]);
        
        return null;
    }
}
