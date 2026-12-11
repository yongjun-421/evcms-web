<?php

namespace App\Services\Ocpp;

use App\Models\OcppPendingCommand;
use Illuminate\Support\Facades\Log;

/**
 * OCPP Command Service
 * 
 * Handles sending OCPP commands from the CSMS to charge points via WebSocket.
 * This service manages remote control operations like starting/stopping transactions
 * and resetting chargers.
 * 
 * Requirements:
 * - 8.1: Send RequestStartTransaction to charge points
 * - 8.3, 8.4: Track and handle RequestStartTransaction responses
 * - 9.1: Send RequestStopTransaction to charge points
 * - 9.3, 9.4: Track and handle RequestStopTransaction responses
 * - 16.3: Send Reset commands to charge points
 */
class OcppCommandService
{
    /**
     * Static array to track active WebSocket connections by charge point ID
     * This is shared across all instances (console command and HTTP requests)
     * Format: ['chargePointId' => $connection]
     *
     * @var array
     */
    private static array $connections = [];

    /**
     * Array to track pending responses by message ID
     * Format: ['messageId' => ['callback' => callable, 'timeout' => timestamp, 'action' => string]]
     * 
     * Requirements: 8.3, 8.4, 9.3, 9.4
     *
     * @var array
     */
    private array $pendingResponses = [];

    /**
     * Response timeout in seconds (default: 30 seconds)
     *
     * @var int
     */
    private int $responseTimeout = 30;

    /**
     * Get WebSocket connection for a specific charge point
     * 
     * Retrieves the active WebSocket connection object for the given charge point ID.
     * Returns null if the charge point is not currently connected.
     *
     * @param string $chargePointId The charge point identifier
     * @return mixed|null The Workerman connection object or null if not found
     */
    public function getConnection(string $chargePointId)
    {
        Log::debug("Looking up connection for charge point", [
            'charge_point_id' => $chargePointId,
            'active_connections' => count(self::$connections)
        ]);

        if (!isset(self::$connections[$chargePointId])) {
            Log::warning("Connection not found for charge point", [
                'charge_point_id' => $chargePointId,
                'available_connections' => array_keys(self::$connections)
            ]);
            return null;
        }

        Log::debug("Connection found for charge point", [
            'charge_point_id' => $chargePointId
        ]);

        return self::$connections[$chargePointId];
    }

    /**
     * Set the connections array
     * 
     * This method allows the StartOCPPServer command to share its connections
     * array with this service, enabling the service to send commands to charge points.
     *
     * @param array $connections Reference to the connections array from StartOCPPServer
     * @return void
     */
    public function setConnections(array &$connections): void
    {
        // StartOCPPServer should call addConnection() for each new connection
        self::$connections = $connections;

        Log::debug("Connections array set in OcppCommandService", [
            'connection_count' => count($connections)
        ]);
    }

    /**
     * Add a connection to the static connections array
     * 
     * This method is called by StartOCPPServer when a new charge point connects.
     *
     * @param string $chargePointId The charge point identifier
     * @param mixed $connection The Workerman connection object
     * @return void
     */
    public static function addConnection(string $chargePointId, $connection): void
    {
        self::$connections[$chargePointId] = $connection;

        Log::debug("Connection added to OcppCommandService", [
            'charge_point_id' => $chargePointId,
            'total_connections' => count(self::$connections)
        ]);
    }

    /**
     * Remove a connection from the static connections array
     * 
     * This method is called by StartOCPPServer when a charge point disconnects.
     *
     * @param string $chargePointId The charge point identifier
     * @return void
     */
    public static function removeConnection(string $chargePointId): void
    {
        if (isset(self::$connections[$chargePointId])) {
            unset(self::$connections[$chargePointId]);

            Log::debug("Connection removed from OcppCommandService", [
                'charge_point_id' => $chargePointId,
                'remaining_connections' => count(self::$connections)
            ]);
        }
    }

    /**
     * Register a pending response callback
     * 
     * Stores a callback function to be executed when a response is received
     * for the given message ID. Includes timeout handling.
     * 
     * Requirements: 8.3, 8.4, 9.3, 9.4
     *
     * @param string $messageId The unique message ID to track
     * @param callable $callback Function to call when response is received
     * @param string $action The OCPP action name (for logging)
     * @return void
     */
    public function registerPendingResponse(string $messageId, callable $callback, string $action): void
    {
        $this->pendingResponses[$messageId] = [
            'callback' => $callback,
            'timeout' => time() + $this->responseTimeout,
            'action' => $action,
            'registered_at' => now()
        ];

        Log::debug("Registered pending response", [
            'message_id' => $messageId,
            'action' => $action,
            'timeout_seconds' => $this->responseTimeout
        ]);
    }

    /**
     * Handle a response from a charge point
     * 
     * Processes CallResult (type 3) or CallError (type 4) messages from charge points
     * and executes the registered callback if one exists.
     * 
     * Requirements: 8.3, 8.4, 9.3, 9.4
     *
     * @param string $messageId The unique message ID from the response
     * @param array $response The full OCPP response message
     * @return bool True if response was handled, false if no pending response found
     */
    public function handleResponse(string $messageId, array $response): bool
    {
        if (!isset($this->pendingResponses[$messageId])) {
            Log::warning("Received response for unknown message ID", [
                'message_id' => $messageId,
                'response_type' => $response[0] ?? 'unknown'
            ]);
            return false;
        }

        $pending = $this->pendingResponses[$messageId];
        $callback = $pending['callback'];
        $action = $pending['action'];

        Log::info("Handling response for pending message", [
            'message_id' => $messageId,
            'action' => $action,
            'response_type' => $response[0] === 3 ? 'CallResult' : 'CallError'
        ]);

        try {
            // Execute the callback with the response
            $callback($response);
        } catch (\Exception $e) {
            Log::error("Error executing response callback", [
                'message_id' => $messageId,
                'action' => $action,
                'error' => $e->getMessage()
            ]);
        } finally {
            // Remove from pending responses
            unset($this->pendingResponses[$messageId]);
        }

        return true;
    }

    /**
     * Check for and handle timed out responses
     * 
     * Should be called periodically to clean up pending responses that have
     * exceeded the timeout period. Executes callbacks with timeout error.
     * 
     * Requirements: 8.3, 8.4, 9.3, 9.4
     *
     * @return int Number of timed out responses handled
     */
    public function handleTimeouts(): int
    {
        $currentTime = time();
        $timedOut = 0;

        foreach ($this->pendingResponses as $messageId => $pending) {
            if ($currentTime > $pending['timeout']) {
                Log::warning("Response timeout for message", [
                    'message_id' => $messageId,
                    'action' => $pending['action'],
                    'timeout_seconds' => $this->responseTimeout
                ]);

                try {
                    // Execute callback with timeout error
                    $timeoutResponse = [
                        4, // CallError
                        $messageId,
                        'Timeout',
                        'Response timeout after ' . $this->responseTimeout . ' seconds',
                        []
                    ];
                    $pending['callback']($timeoutResponse);
                } catch (\Exception $e) {
                    Log::error("Error executing timeout callback", [
                        'message_id' => $messageId,
                        'action' => $pending['action'],
                        'error' => $e->getMessage()
                    ]);
                } finally {
                    unset($this->pendingResponses[$messageId]);
                    $timedOut++;
                }
            }
        }

        if ($timedOut > 0) {
            Log::info("Handled timed out responses", [
                'count' => $timedOut
            ]);
        }

        return $timedOut;
    }

    /**
     * Get count of pending responses
     * 
     * @return int Number of pending responses
     */
    public function getPendingResponseCount(): int
    {
        return count($this->pendingResponses);
    }

    /**
     * Set response timeout in seconds
     * 
     * @param int $seconds Timeout in seconds
     * @return void
     */
    public function setResponseTimeout(int $seconds): void
    {
        $this->responseTimeout = $seconds;

        Log::debug("Response timeout updated", [
            'timeout_seconds' => $seconds
        ]);
    }

    /**
     * Send RequestStartTransaction command to charge point
     * 
     * Sends an OCPP 2.0.1 RequestStartTransaction message to initiate a charging
     * session remotely. This is used when a user wants to start charging from
     * the mobile app or when an admin triggers a remote start.
     * 
     *
     * @param \App\Models\Charger $charger The charger to start
     * @param string $idToken The authorization token (RFID, mobile app token, etc.)
     * @param int $evseId The EVSE (connector) ID to use (default: 1)
     * @param int|null $vehicleId The vehicle ID to associate with this session (optional)
     * @param int|null $initialSoc The initial battery percentage (0-100) (optional)
     * @return array Response containing status and message_id
     * @throws \Exception If charger is offline or not available
     */
    public function sendRemoteStart(\App\Models\Charger $charger, string $idToken, int $evseId = 1, ?int $vehicleId = null, ?int $initialSoc = null): array
    {
        Log::info("Attempting to send remote start command", [
            'charger_id' => $charger->id,
            'charge_point_id' => $charger->charge_point_id,
            'id_token' => $idToken,
            'evse_id' => $evseId,
            'vehicle_id' => $vehicleId,
            'initial_soc' => $initialSoc
        ]);

        // --- Validate charger is ONLINE ---
        if (!$charger->isOnline()) {
            Log::warning("Cannot send remote start - charger is offline", [
                'charger_id' => $charger->id,
                'charge_point_id' => $charger->charge_point_id
            ]);
            throw new \Exception("Charger is offline");
        }

        // --- Allow available OR reserved ---
        // Prevent starting if reserved by another member handled externally
        if (!in_array($charger->status, ['available', 'reserved'])) {
            Log::warning("Cannot send remote start - charger not in allowed start state", [
                'charger_id' => $charger->id,
                'charge_point_id' => $charger->charge_point_id,
                'current_status' => $charger->status
            ]);
            throw new \Exception("Charger cannot start in current state: {$charger->status}");
        }

        //Generate unique message ID
        $uniqueId = \Illuminate\Support\Str::uuid()->toString();

        // Generate a remote start ID (required by some OCPP implementations)
        $remoteStartId = rand(1000, 9999);

        // Build idToken with optional initial SOC
        $idTokenPayload = [
            'idToken' => $idToken,
            'type' => 'ISO14443'
        ];

        if ($initialSoc !== null) {
            $idTokenPayload['additionalInfo'] = [
                [
                    'additionalIdToken' => (string) $initialSoc,
                    'type' => 'InitialSoC'
                ]
            ];
        }

        // Create pending command entry
        $pendingCommand = OcppPendingCommand::create([
            'charge_point_id' => $charger->charge_point_id,
            'command' => 'RequestStartTransaction',
            'payload' => [
                'remoteStartId' => $remoteStartId,
                'evseId' => $evseId,
                'idToken' => $idTokenPayload,
            ],
            'message_id' => $uniqueId,
            'status' => 'pending',
            'metadata' => $vehicleId ? ['vehicle_id' => $vehicleId] : null,
        ]);

        Log::info("Remote start command queued in database", [
            'charger_id' => $charger->id,
            'charge_point_id' => $charger->charge_point_id,
            'message_id' => $uniqueId,
            'id_token' => $idToken,
            'evse_id' => $evseId,
            'vehicle_id' => $vehicleId,
            'initial_soc' => $initialSoc,
            'pending_command_id' => $pendingCommand->id
        ]);

        // Return response
        return [
            'status' => 'queued',
            'message_id' => $uniqueId,
            'charger_id' => $charger->id,
            'charge_point_id' => $charger->charge_point_id,
            'pending_command_id' => $pendingCommand->id
        ];
    }


    /**
     * Send RequestStopTransaction command to charge point
     * 
     * Sends an OCPP 2.0.1 RequestStopTransaction message to stop a charging
     * session remotely. This is used when a user wants to stop charging from
     * the mobile app or when an admin triggers a remote stop.
     * 
     * Requirements: 9.1, 9.2, 9.7
     *
     * @param \App\Models\ChargingSession $session The active charging session to stop
     * @return array Response containing status and message_id
     * @throws \Exception If charger is offline or session is invalid
     */
    public function sendRemoteStop(\App\Models\ChargingSession $session): array
    {
        Log::info("Attempting to send remote stop command", [
            'session_id' => $session->id,
            'transaction_id' => $session->transaction_id,
            'charger_id' => $session->charger_id
        ]);

        // Load charger relationship if not already loaded
        if (!$session->relationLoaded('charger')) {
            $session->load('charger');
        }

        $charger = $session->charger;

        // Validate charger is online
        if (!$charger->isOnline()) {
            Log::warning("Cannot send remote stop - charger is offline", [
                'session_id' => $session->id,
                'charger_id' => $charger->id,
                'charge_point_id' => $charger->charge_point_id
            ]);
            throw new \Exception("Charger is offline");
        }

        // Generate unique message ID
        $uniqueId = \Illuminate\Support\Str::uuid()->toString();

        // Build RequestStopTransaction OCPP 2.0.1 message payload
        $payload = [
            'transactionId' => $session->transaction_id
        ];

        // Create pending command in database (for cross-process communication)
        $pendingCommand = OcppPendingCommand::create([
            'charge_point_id' => $charger->charge_point_id,
            'command' => 'RequestStopTransaction',
            'payload' => $payload,
            'message_id' => $uniqueId,
            'status' => 'pending',
        ]);

        Log::info("Remote stop command queued in database", [
            'session_id' => $session->id,
            'transaction_id' => $session->transaction_id,
            'charger_id' => $charger->id,
            'charge_point_id' => $charger->charge_point_id,
            'message_id' => $uniqueId,
            'pending_command_id' => $pendingCommand->id
        ]);

        // Return status and message_id
        // The Workerman process will pick up this command and send it
        return [
            'status' => 'queued',
            'message_id' => $uniqueId,
            'session_id' => $session->id,
            'transaction_id' => $session->transaction_id,
            'charger_id' => $charger->id,
            'charge_point_id' => $charger->charge_point_id,
            'pending_command_id' => $pendingCommand->id
        ];
    }

    /**
     * Send Reset command to charge point
     * 
     * Sends an OCPP 2.0.1 Reset message to restart a charge point.
     * This is used by administrators to remotely reset chargers for
     * maintenance or troubleshooting purposes.
     * 
     * Requirements: 16.3
     *
     * @param \App\Models\Charger $charger The charger to reset
     * @param string $type The reset type: 'Immediate' or 'OnIdle' (default: 'Immediate')
     * @return array Response containing status and message_id
     * @throws \Exception If charger is offline or connection not found
     */
    public function sendReset(\App\Models\Charger $charger, string $type = 'Immediate'): array
    {
        Log::info("Attempting to send reset command", [
            'charger_id' => $charger->id,
            'charge_point_id' => $charger->charge_point_id,
            'reset_type' => $type
        ]);

        // Validate reset type
        if (!in_array($type, ['Immediate', 'OnIdle'])) {
            throw new \Exception("Invalid reset type. Must be 'Immediate' or 'OnIdle'");
        }

        // Validate charger is online
        if (!$charger->isOnline()) {
            Log::warning("Cannot send reset - charger is offline", [
                'charger_id' => $charger->id,
                'charge_point_id' => $charger->charge_point_id
            ]);
            throw new \Exception("Charger is offline");
        }

        // Get WebSocket connection
        $connection = $this->getConnection($charger->charge_point_id);

        if (!$connection) {
            Log::error("WebSocket connection not found for charge point", [
                'charger_id' => $charger->id,
                'charge_point_id' => $charger->charge_point_id
            ]);
            throw new \Exception("Charger connection not found");
        }

        // Generate unique message ID
        $uniqueId = \Illuminate\Support\Str::uuid()->toString();

        // Build Reset OCPP 2.0.1 message
        $message = [
            2, // Call message type
            $uniqueId,
            'Reset',
            [
                'type' => $type
            ]
        ];

        // Register response callback
        $this->registerPendingResponse($uniqueId, function ($response) use ($charger, $uniqueId, $type) {
            $messageType = $response[0];

            if ($messageType === 3) {
                // CallResult - Success response
                $payload = $response[2] ?? [];
                $status = $payload['status'] ?? 'Unknown';

                Log::info("Reset accepted by charge point", [
                    'charger_id' => $charger->id,
                    'charge_point_id' => $charger->charge_point_id,
                    'message_id' => $uniqueId,
                    'reset_type' => $type,
                    'status' => $status
                ]);

                // The charge point will disconnect and reconnect after reset
                // This will be handled by the onClose and onConnect handlers

            } elseif ($messageType === 4) {
                // CallError - Error response
                $errorCode = $response[2] ?? 'Unknown';
                $errorDescription = $response[3] ?? 'No description';

                Log::warning("Reset rejected by charge point", [
                    'charger_id' => $charger->id,
                    'charge_point_id' => $charger->charge_point_id,
                    'message_id' => $uniqueId,
                    'reset_type' => $type,
                    'error_code' => $errorCode,
                    'error_description' => $errorDescription
                ]);
            }
        }, 'Reset');

        // Send via WebSocket connection
        try {
            $connection->send(json_encode($message));

            Log::info("Reset command sent successfully", [
                'charger_id' => $charger->id,
                'charge_point_id' => $charger->charge_point_id,
                'message_id' => $uniqueId,
                'reset_type' => $type
            ]);

            // Return status and message_id
            return [
                'status' => 'sent',
                'message_id' => $uniqueId,
                'charger_id' => $charger->id,
                'charge_point_id' => $charger->charge_point_id,
                'reset_type' => $type
            ];
        } catch (\Exception $e) {
            // Remove pending response on send failure
            unset($this->pendingResponses[$uniqueId]);

            Log::error("Failed to send reset command", [
                'charger_id' => $charger->id,
                'charge_point_id' => $charger->charge_point_id,
                'error' => $e->getMessage()
            ]);
            throw new \Exception("Failed to send reset command: " . $e->getMessage());
        }
    }
}
