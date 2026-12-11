<?php

namespace App\Services\Ocpp;

use App\Models\ChargingSession;
use App\Models\Member;
use App\Events\ChargingStartedEvent;
use App\Events\ChargingProgressEvent;
use App\Events\ChargingCompleteEvent;
use App\Services\V1\FCMService;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * FCM Service for sending push notifications
     *
     * @var FCMService
     */
    private FCMService $fcmService;

    /**
     * Initialize NotificationService with FCMService dependency
     *
     * @param FCMService $fcmService
     * @return void
     */
    public function __construct(FCMService $fcmService)
    {
        $this->fcmService = $fcmService;
    }

    /**
     * Send session started notifications
     *
     * @param ChargingSession $session
     * @return void
     */
    public function sendSessionStarted(ChargingSession $session): void
    {
        // Load relationships if not already loaded
        $session->load(['member', 'charger.station']);

        // 1. Dispatch Laravel event for broadcasting
        event(new ChargingStartedEvent($session));

        // 2. Send FCM push notification (for background users)
        if ($session->member) {
            $this->sendFcmNotification($session->member, [
                'title' => 'Charging Started',
                'body' => 'Your charging session has begun',
                'data' => [
                    'type' => 'charging_started',
                    'session_id' => $session->id,
                    'charger_id' => $session->charger_id,
                    'station_name' => $session->charger->station->name ?? 'Unknown Station',
                ]
            ]);
        }

        Log::info("Session started notifications sent", [
            'session_id' => $session->id,
            'member_id' => $session->member_id
        ]);
    }

    /**
     * Send session progress updates
     *
     * @param ChargingSession $session
     * @return void
     */
    public function sendSessionProgress(ChargingSession $session): void
    {
        // Load relationships if not already loaded
        $session->load(['member', 'charger']);

        // Only broadcast via Laravel event (too frequent for push notifications)
        event(new ChargingProgressEvent($session));

        Log::debug("Session progress notification sent", [
            'session_id' => $session->id,
            'percentage' => $session->charging_percentage
        ]);
    }

    /**
     * Send session completed notifications
     *
     * @param ChargingSession $session
     * @return void
     */
    public function sendSessionCompleted(ChargingSession $session): void
    {
        // Load relationships if not already loaded
        $session->load(['member', 'charger.station']);

        // 1. Dispatch Laravel event for broadcasting
        event(new ChargingCompleteEvent($session));

        // 2. Send FCM push notification
        if ($session->member) {
            $this->sendFcmNotification($session->member, [
                'title' => 'Charging Complete',
                'body' => sprintf(
                    'Your vehicle is fully charged. Total: %.2f kWh, Cost: $%.2f',
                    $session->energy_consumed ?? 0,
                    $session->cost ?? 0
                ),
                'data' => [
                    'type' => 'charging_completed',
                    'session_id' => $session->id,
                    'energy_consumed' => $session->energy_consumed,
                    'cost' => $session->cost,
                ]
            ]);
        }

        Log::info("Session completed notifications sent", [
            'session_id' => $session->id,
            'member_id' => $session->member_id,
            'energy_consumed' => $session->energy_consumed,
            'cost' => $session->cost
        ]);
    }

    /**
     * Send FCM push notification using existing FCMService
     *
     * @param Member $member
     * @param array $notification
     * @return void
     */
    public function sendFcmNotification(Member $member, array $notification): void
    {
        try {
            // Get FCM token from member's notification settings
            $fcmToken = $member->routeNotificationForFcm();

            if (!$fcmToken) {
                Log::debug("No FCM token for member, skipping push notification", [
                    'member_id' => $member->id
                ]);
                return;
            }

            // Prepare notification data for FCMService
            $fcmData = [
                'title' => $notification['title'],
                'body' => $notification['body'],
                'priority' => 'high',
            ];

            // Add action data if present
            if (isset($notification['data'])) {
                $fcmData['action'] = [
                    'type' => $notification['data']['type'] ?? 'charging_event',
                    'screen' => $this->getScreenForNotificationType($notification['data']['type'] ?? ''),
                ];
                
                // Add all data fields for the mobile app to use
                foreach ($notification['data'] as $key => $value) {
                    $fcmData['action'][$key] = $value;
                }
            }

            // Send notification using existing FCMService
            $success = $this->fcmService->sendToToken($fcmToken, $fcmData);

            if ($success) {
                Log::info("FCM notification sent successfully", [
                    'member_id' => $member->id,
                    'notification_type' => $notification['data']['type'] ?? 'unknown'
                ]);
            } else {
                Log::warning("FCM notification failed", [
                    'member_id' => $member->id,
                    'notification_type' => $notification['data']['type'] ?? 'unknown'
                ]);
            }
        } catch (\Exception $e) {
            Log::error("FCM notification exception", [
                'member_id' => $member->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get the mobile app screen to navigate to based on notification type
     *
     * @param string $type
     * @return string
     */
    private function getScreenForNotificationType(string $type): string
    {
        return match($type) {
            'charging_started', 'charging_completed' => 'ChargingSessionDetails',
            'charging_progress' => 'ActiveCharging',
            default => 'Home',
        };
    }
}
