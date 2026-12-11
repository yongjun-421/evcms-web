<?php

namespace App\Http\Controllers\Api\V1\Notification;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\NotificationSetting;
class NotificationController extends Controller
{
    public function sendPushNotification()
    {
        $tokens = NotificationSetting::pluck('device_token')->toArray();
        
        // Filter out any null or empty tokens
        $validTokens = array_filter($tokens);
        
        if (empty($validTokens)) {
            // No tokens, no need to call the API
            return ['status' => 'error', 'message' => 'No valid device tokens found.'];
        }

        $messages = [];
        foreach ($validTokens as $token) {
            // You can also add a check here to see if the token format is valid
            // if (is_string($token) && str_starts_with($token, 'ExponentPushToken[')) {
                $messages[] = [
                    'to' => $token,
                    'title' => 'EV Charger',
                    'body' => 'Hello World!',
                    'sound' => 'default', 
                ];
            // }
        }


        if (empty($messages)) {
            return ['status' => 'error', 'message' => 'No messages to send.'];
        }

        // 1. This MUST be a POST request
        $response = Http::post('https://exp.host/--/api/v2/push/send', $messages);


        return $response->json();
    }

}
