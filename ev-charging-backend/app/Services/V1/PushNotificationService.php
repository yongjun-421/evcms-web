<?php

namespace App\Services\V1;

use Illuminate\Support\Facades\Http;
use App\Models\Member;
use Google\Client as GoogleClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
class PushNotificationService
{   
    public function sendNotification(string $target, string $title, string $body, string $type = 'general')
    {
        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            Log::error('FCM: Failed to generate access token.');
            return false;
        }
        $projectId = config('services.firebase.project_id') ?? $this->getProjectIdFromJson();
        $payload = [
            'message' => [
                'token' => $target,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'data' => [
                    'type' => $type,
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK'
                ],
                'android' => [
                    'priority' => 'high',
                    'notification' => [
                        'sound' => 'default',
                        'channel_id' => 'default',
                        'visibility' => 'PUBLIC',
                        'default_sound' => true,
                        'default_vibrate_timings' => true,
                    ],
                ],
                'apns' => [
                    'headers' => [
                        'apns-priority' => '10',
                    ],
                    'payload' => [
                        'aps' => [
                            'sound' => 'default',
                            'content-available' => 1,
                        ],
                    ],
                ],
            ]
        ];

        $response = Http::withToken($accessToken)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", $payload);

        if ($response->failed()) {
            Log::error('FCM Send Failed: ' . $response->body());
            return false;
        }

        return $response->json();
    }
    private function getAccessToken()
    {
        return Cache::remember('fcm_v1_access_token', 3300, function () {
            $credentialsFilePath = storage_path('app/firebase_credentials.json');

            if (!file_exists($credentialsFilePath)) {
                return null;
            }

            $client = new GoogleClient();
            $client->setAuthConfig($credentialsFilePath);
            $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
            $client->refreshTokenWithAssertion();

            $token = $client->getAccessToken();
            return $token['access_token'];
        });
    }
    private function getProjectIdFromJson()
    {
        $path = storage_path('app/firebase_credentials.json');
        if (!file_exists($path))
            return null;

        $json = json_decode(file_get_contents($path), true);
        return $json['project_id'] ?? null;
    }
    public function sendReservationConfirmed(Member $user, string $body)
    {
        if (
            !($user->notificationSettings?->allow_all
                && $user->notificationSettings?->reservation_updates)
        ) {
            return false;
        }

        $target = $user->routeNotificationForFcm();

        if (!$target) {
            return false;
        }

        return $this->sendNotification(
            $target,
            'Reservation Confirmed',
            $body,
            'reservation'
        );
    }
    public function sendReservationReminder(Member $user, string $body)
    {
        if (
            !($user->notificationSettings?->allow_all
                && $user->notificationSettings?->reservation_updates)
        ) {
            return false;
        }

        $target = $user->routeNotificationForFcm();

        if (!$target) {
            return false;
        }

        return $this->sendNotification(
            $target,
            'Reservation Reminder',
            $body,
            'reservation'
        );
    }
    public function sendAccountUpdate(Member $user, string $body)
    {
        if (
            !($user->notificationSettings?->allow_all
                && $user->notificationSettings?->account_updates)
        ) {
            return false;
        }

        $target = $user->routeNotificationForFcm();

        if (!$target) {
            return false;
        }

        return $this->sendNotification(
            $target,
            'Account Update',
            $body,
            'account'
        );
    }
    public function sendChargingSessionUpdate(Member $user, string $body)
    {
        if (
            !($user->notificationSettings?->allow_all
                && $user->notificationSettings?->charging_updates)
        ) {
            return false;
        }

        $target = $user->routeNotificationForFcm();

        if (!$target) {
            return false;
        }

        return $this->sendNotification(
            $target,
            'Charging Session Update',
            $body,
            'charging'
        );
    }
}
