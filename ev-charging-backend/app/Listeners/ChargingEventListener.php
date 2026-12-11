<?php

namespace App\Listeners;

use App\Events\ChargingStartedEvent;
use App\Events\ChargingProgressEvent;
use App\Events\ChargingCompleteEvent;
use App\Events\ChargingInterruptedEvent;
use App\Services\Admin\NotificationService;
use Illuminate\Support\Facades\Log;

/**
 * Class ChargingEventListener
 * 
 * Listens for charging session events and triggers automated notifications
 * based on configured templates. Handles all charging lifecycle events:
 * - Charging Started
 * - Charging Progress
 * - Charging Complete
 * - Charging Interrupted
 */
class ChargingEventListener
{
    /**
     * Notification Service for triggering automated notifications
     *
     * @var NotificationService
     */
    private NotificationService $notificationService;

    /**
     * Initialize ChargingEventListener with NotificationService dependency
     *
     * @param NotificationService $notificationService
     * @return void
     */
    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Handle ChargingStartedEvent
     * Triggers automated notification when a charging session begins
     *
     * @param ChargingStartedEvent $event
     * @return void
     */
    public function handleChargingStarted(ChargingStartedEvent $event): void
    {
        try {
            // Extract session from event
            $session = $event->session;
            $member = $session->member;

            // Skip if no member associated with session
            if (!$member) {
                Log::info("Charging started but no member associated with session ID: {$session->id}");
                return;
            }

            // Build session data array for notification
            $sessionData = [
                'session_id' => $session->id,
                'transaction_id' => $session->transaction_id,
                'charger_id' => $session->charger_id,
                'start_time' => $session->start_time?->format('Y-m-d H:i:s'),
                'status' => $session->status,
            ];

            // Call NotificationService to trigger "Charging Started" notification
            $this->notificationService->triggerChargingNotification(
                'Charging Started',
                $member,
                $sessionData
            );

            Log::info("Charging started notification triggered for member ID: {$member->id}");
        } catch (\Exception $e) {
            Log::error("Failed to trigger charging started notification: " . $e->getMessage());
        }
    }

    /**
     * Handle ChargingProgressEvent
     * Triggers automated notification when charging reaches progress milestones
     *
     * @param ChargingProgressEvent $event
     * @return void
     */
    public function handleChargingProgress(ChargingProgressEvent $event): void
    {
        try {
            // Extract session from event
            $session = $event->session;
            $member = $session->member;

            // Skip if no member associated with session
            if (!$member) {
                Log::info("Charging progress but no member associated with session ID: {$session->id}");
                return;
            }

            // Build session data array for notification
            $sessionData = [
                'session_id' => $session->id,
                'transaction_id' => $session->transaction_id,
                'charger_id' => $session->charger_id,
                'energy_consumed' => $session->energy_consumed,
                'charging_percentage' => $session->charging_percentage,
                'cost' => $session->cost,
                'estimated_completion_time' => $session->estimated_completion_time?->format('Y-m-d H:i:s'),
                'progress' => $session->charging_percentage ?? 0,
            ];

            // Call NotificationService to trigger "Charging Progress" notification
            $this->notificationService->triggerChargingNotification(
                'Charging Progress',
                $member,
                $sessionData
            );

            Log::info("Charging progress notification triggered for member ID: {$member->id} at {$session->charging_percentage}%");
        } catch (\Exception $e) {
            Log::error("Failed to trigger charging progress notification: " . $e->getMessage());
        }
    }

    /**
     * Handle ChargingCompleteEvent
     * Triggers automated notification when a charging session completes successfully
     *
     * @param ChargingCompleteEvent $event
     * @return void
     */
    public function handleChargingComplete(ChargingCompleteEvent $event): void
    {
        try {
            // Extract session from event
            $session = $event->session;
            $member = $session->member;

            // Skip if no member associated with session
            if (!$member) {
                Log::info("Charging completed but no member associated with session ID: {$session->id}");
                return;
            }

            // Build session data array for notification
            $sessionData = [
                'session_id' => $session->id,
                'transaction_id' => $session->transaction_id,
                'charger_id' => $session->charger_id,
                'start_time' => $session->start_time?->format('Y-m-d H:i:s'),
                'end_time' => $session->end_time?->format('Y-m-d H:i:s'),
                'energy_consumed' => $session->energy_consumed,
                'cost' => $session->cost,
                'duration_minutes' => $session->start_time && $session->end_time 
                    ? $session->start_time->diffInMinutes($session->end_time) 
                    : null,
                'status' => $session->status,
            ];

            // Call NotificationService to trigger "Charging Complete" notification
            $this->notificationService->triggerChargingNotification(
                'Charging Complete',
                $member,
                $sessionData
            );

            Log::info("Charging complete notification triggered for member ID: {$member->id}");
        } catch (\Exception $e) {
            Log::error("Failed to trigger charging complete notification: " . $e->getMessage());
        }
    }

    /**
     * Handle ChargingInterruptedEvent
     * Triggers automated notification when a charging session is interrupted or fails
     *
     * @param ChargingInterruptedEvent $event
     * @return void
     */
    public function handleChargingInterrupted(ChargingInterruptedEvent $event): void
    {
        try {
            // Extract member, session data, and reason from event
            $member = $event->member;
            $sessionData = $event->sessionData;
            $reason = $event->reason;

            // Add interruption reason to session data for placeholder replacement
            $sessionData['reason'] = $reason;

            // Call NotificationService to trigger "Charging Interrupted" notification
            $this->notificationService->triggerChargingNotification(
                'Charging Interrupted',
                $member,
                $sessionData
            );

            Log::info("Charging interrupted notification triggered for member ID: {$member->id}, reason: {$reason}");
        } catch (\Exception $e) {
            Log::error("Failed to trigger charging interrupted notification: " . $e->getMessage());
        }
    }
}
