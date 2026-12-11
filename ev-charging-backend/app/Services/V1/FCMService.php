<?php

namespace App\Services\V1;

/**
 * Class FCMService
 * 
 * Handles all Firebase Cloud Messaging (FCM) interactions for sending
 * push notifications to mobile devices.
 */
class FCMService
{
    /**
     * FCM API URL for sending messages
     *
     * @var string
     */
    private string $fcmApiUrl;

    /**
     * Path to the Firebase service account credentials JSON file
     *
     * @var string
     */
    private string $credentialsPath;

    /**
     * Firebase project ID
     *
     * @var string
     */
    private string $projectId;

    /**
     * Initialize FCMService with configuration from config/services.php
     *
     * @return void
     */
    public function __construct()
    {
        $this->projectId = config('services.fcm.project_id') ?? '';
        $this->credentialsPath = config('services.fcm.credentials_path') ?? '';
        $this->fcmApiUrl = config('services.fcm.api_url') ?? '';
    }

    /**
     * Construct FCM message payload from notification data
     *
     * @param string $token Device token to send notification to
     * @param array $data Notification data containing title, body, and optional action
     * @return array FCM message payload
     */
    private function buildMessage(string $token, array $data): array
    {
        // Base message structure
        $message = [
            'message' => [
                'token' => $token,
                'notification' => [
                    'title' => $data['title'] ?? '',
                    'body' => $data['body'] ?? '',
                ],
            ],
        ];

        // Add action data if present
        if (isset($data['action']) && is_array($data['action'])) {
            $message['message']['data'] = [];
            
            if (isset($data['action']['type'])) {
                $message['message']['data']['action_type'] = $data['action']['type'];
            }
            
            if (isset($data['action']['screen'])) {
                $message['message']['data']['screen'] = $data['action']['screen'];
            }
            
            if (isset($data['action']['url'])) {
                $message['message']['data']['url'] = $data['action']['url'];
            }
        }

        // Add platform-specific priority settings
        // Determine priority level (default to high if not specified)
        $priority = $data['priority'] ?? 'high';
        
        // Android priority settings
        $message['message']['android'] = [
            'priority' => $priority === 'high' ? 'high' : 'normal',
        ];

        // iOS (APNS) priority settings
        // Priority 10 = high, 5 = normal
        $apnsPriority = $priority === 'high' ? '10' : '5';
        $message['message']['apns'] = [
            'headers' => [
                'apns-priority' => $apnsPriority,
            ],
        ];

        return $message;
    }

    /**
     * Get OAuth 2.0 access token using Google service account credentials
     * Token is cached for 55 minutes to avoid unnecessary API calls
     *
     * @return string Access token for FCM API authentication
     * @throws \Exception If credentials file is not found or token generation fails
     */
    private function getAccessToken(): string
    {
        // Return cached token if still valid
        return \Illuminate\Support\Facades\Cache::remember('fcm_access_token', 3300, function () {
            return $this->generateAccessToken();
        });
    }

    /**
     * Generate a new OAuth 2.0 access token from service account credentials
     * Uses Google's official auth library for secure token generation
     *
     * @return string Access token for FCM API authentication
     * @throws \Exception If credentials file is not found or token generation fails
     */
    private function generateAccessToken(): string
    {
        // Check if credentials file exists
        if (!file_exists($this->credentialsPath)) {
            throw new \Exception("FCM credentials file not found at: {$this->credentialsPath}");
        }

        try {
            // Use Google's official auth library to handle JWT signing and token generation
            // This is the recommended approach per Google's documentation
            $credentials = new \Google\Auth\Credentials\ServiceAccountCredentials(
                'https://www.googleapis.com/auth/firebase.messaging',
                $this->credentialsPath
            );

            // Fetch the access token
            $authToken = $credentials->fetchAuthToken();

            if (!isset($authToken['access_token'])) {
                throw new \Exception("Access token not found in response");
            }

            return $authToken['access_token'];
        } catch (\Exception $e) {
            throw new \Exception("Failed to obtain FCM access token: " . $e->getMessage());
        }
    }

    /**
     * Send HTTP POST request to FCM API
     *
     * @param array $message FCM message payload
     * @return array Response from FCM API
     * @throws \Exception If API request fails
     */
    private function sendToFCM(array $message): array
    {
        // Get OAuth 2.0 access token
        $accessToken = $this->getAccessToken();

        // Send request to FCM API
        $response = \Illuminate\Support\Facades\Http::withHeaders([
            'Authorization' => 'Bearer ' . $accessToken,
            'Content-Type' => 'application/json',
        ])->post($this->fcmApiUrl, $message);

        // Return response as array
        return $response->json() ?? [];
    }

    /**
     * Process FCM API response and handle errors
     *
     * @param array $response Response from FCM API
     * @param string $token Device token that was sent to
     * @return bool True if notification was sent successfully, false otherwise
     */
    private function handleResponse(array $response, string $token): bool
    {
        // Check if response contains an error
        if (isset($response['error'])) {
            $errorCode = $response['error']['code'] ?? 'UNKNOWN';
            $errorMessage = $response['error']['message'] ?? 'Unknown error';
            $errorStatus = $response['error']['status'] ?? 'UNKNOWN';

            // Log the error for debugging
            \Illuminate\Support\Facades\Log::error('FCM API Error', [
                'error_code' => $errorCode,
                'error_status' => $errorStatus,
                'error_message' => $errorMessage,
                'token' => substr($token, 0, 20) . '...', // Log partial token for privacy
            ]);

            // Handle specific error types
            switch ($errorStatus) {
                case 'INVALID_ARGUMENT':
                case 'UNREGISTERED':
                    // Token is invalid or device has uninstalled the app
                    $this->markTokenInvalid($token);
                    \Illuminate\Support\Facades\Log::warning('Invalid FCM token marked for removal', [
                        'token' => substr($token, 0, 20) . '...',
                        'error_status' => $errorStatus,
                    ]);
                    return false;

                case 'QUOTA_EXCEEDED':
                    // FCM quota has been exceeded
                    \Illuminate\Support\Facades\Log::critical('FCM quota exceeded', [
                        'error_message' => $errorMessage,
                    ]);
                    throw new \App\Exceptions\FCMQuotaExceededException(
                        'FCM quota exceeded. Please try again later or contact support.'
                    );

                default:
                    // Log other errors but don't throw exception
                    \Illuminate\Support\Facades\Log::error('FCM error: ' . $errorStatus, [
                        'error_code' => $errorCode,
                        'error_message' => $errorMessage,
                    ]);
                    return false;
            }
        }

        // Success - notification was sent
        return true;
    }

    /**
     * Mark a device token as invalid by clearing it from notification_settings
     *
     * @param string $token The invalid device token to clear
     * @return void
     */
    private function markTokenInvalid(string $token): void
    {
        try {
            // Find notification settings with this device token and clear it
            // Note: This assumes device_token field exists in notification_settings table
            \Illuminate\Support\Facades\DB::table('notification_settings')
                ->where('device_token', $token)
                ->update(['device_token' => null]);

            \Illuminate\Support\Facades\Log::info('Device token marked as invalid and cleared', [
                'token' => substr($token, 0, 20) . '...',
            ]);
        } catch (\Exception $e) {
            // Log error but don't throw - this is a cleanup operation
            \Illuminate\Support\Facades\Log::error('Failed to mark token as invalid', [
                'token' => substr($token, 0, 20) . '...',
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Send notification to a single device token
     *
     * @param string $token Device token to send notification to
     * @param array $data Notification data containing title, body, and optional action
     * @return bool True if notification was sent successfully, false otherwise
     */
    public function sendToToken(string $token, array $data): bool
    {
        try {
            // Build FCM message payload
            $message = $this->buildMessage($token, $data);

            // Send to FCM API
            $response = $this->sendToFCM($message);

            // Handle response and return result
            return $this->handleResponse($response, $token);
        } catch (\App\Exceptions\FCMQuotaExceededException $e) {
            // Re-throw quota exceeded exception
            throw $e;
        } catch (\Exception $e) {
            // Log error and return false for other exceptions
            \Illuminate\Support\Facades\Log::error('Failed to send notification to token', [
                'token' => substr($token, 0, 20) . '...',
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Send notification to multiple device tokens
     * 
     * Sends to each token individually with proper error handling.
     * While not as efficient as true batch sending, this approach is:
     * - Simple and reliable
     * - Provides detailed per-token results
     * - Handles errors gracefully
     * - Works well for batches up to 500 tokens
     *
     * @param array $tokens Array of device tokens (max 500)
     * @param array $data Notification data containing title, body, and optional action
     * @return array Array with 'success' and 'failure' counts and 'results' array
     * @throws \Exception If token count exceeds 500
     */
    public function sendMulticast(array $tokens, array $data): array
    {
        // Validate token count
        if (count($tokens) > 500) {
            throw new \Exception('FCM multicast supports maximum 500 tokens per request. Received: ' . count($tokens));
        }

        if (empty($tokens)) {
            return [
                'success' => 0,
                'failure' => 0,
                'results' => [],
            ];
        }

        $results = [
            'success' => 0,
            'failure' => 0,
            'results' => [],
        ];

        // Send to each token individually
        foreach ($tokens as $token) {
            try {
                $success = $this->sendToToken($token, $data);
                
                if ($success) {
                    $results['success']++;
                    $results['results'][] = [
                        'token' => substr($token, 0, 20) . '...',
                        'status' => 'success',
                    ];
                } else {
                    $results['failure']++;
                    $results['results'][] = [
                        'token' => substr($token, 0, 20) . '...',
                        'status' => 'failed',
                        'error' => 'Send failed (check logs for details)',
                    ];
                }
            } catch (\App\Exceptions\FCMQuotaExceededException $e) {
                // Re-throw quota exceeded exception
                throw $e;
            } catch (\Exception $e) {
                $results['failure']++;
                $results['results'][] = [
                    'token' => substr($token, 0, 20) . '...',
                    'status' => 'error',
                    'error' => $e->getMessage(),
                ];
            }
        }

        \Illuminate\Support\Facades\Log::info('FCM multicast completed', [
            'total' => count($tokens),
            'success' => $results['success'],
            'failure' => $results['failure'],
        ]);

        return $results;
    }

    /**
     * Send notification to multiple device tokens (legacy method)
     * 
     * This method is kept for backward compatibility but now uses individual sends internally.
     *
     * @param array $tokens Array of device tokens to send notification to
     * @param array $data Notification data containing title, body, and optional action
     * @return array Array with 'success' and 'failure' counts and 'results' array
     */
    public function sendToMultiple(array $tokens, array $data): array
    {
        // Use multicast for better performance
        return $this->sendMulticast($tokens, $data);
    }
}
