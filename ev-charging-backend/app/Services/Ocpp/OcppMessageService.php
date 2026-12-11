<?php

namespace App\Services\Ocpp;

use App\Models\Charger;
use App\Models\Station;
use App\Models\OcppConnection;
use App\Models\OcppMessageLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * OCPP Message Service
 * 
 * Handles routing and processing of OCPP 2.0.1 messages from charge points.
 * This service acts as the main message handler for the OCPP Central System (CSMS).
 * 
 */
class OcppMessageService
{
    /**
     * Create a new OcppMessageService instance
     *
     * @param ChargingSessionService $sessionService Service for managing charging sessions
     * @param ChargerStatusService $statusService Service for managing charger status
     * @param NotificationService $notificationService Service for sending notifications
     */
    public function __construct(
        private ChargingSessionService $sessionService,
        private ChargerStatusService $statusService,
        private NotificationService $notificationService
    ) {}

    /**
     * Main message router for OCPP messages
     * 
     * Parses incoming OCPP message, logs it, and routes to appropriate handler.
     * Handles unknown actions with NotSupported error.
     *
     * @param string $chargePointId The charge point identifier
     * @param array $message OCPP message array [messageType, uniqueId, action, payload]
     * @return array OCPP response message
     */
    public function handleMessage(string $chargePointId, array $message): array
    {
        // Parse OCPP message structure
        // [messageType, uniqueId, action, payload]
        $messageType = $message[0] ?? null; // 2=Call, 3=CallResult, 4=CallError
        $uniqueId = $message[1] ?? '';
        $action = $message[2] ?? '';
        $payload = $message[3] ?? [];

        // Validate message structure
        if ($messageType !== 2) {
            Log::warning("Invalid OCPP message type received", [
                'charge_point_id' => $chargePointId,
                'message_type' => $messageType,
                'expected' => 2
            ]);
            return OcppErrorHandler::formationViolation(
                $uniqueId,
                "Expected Call message (type 2), received type {$messageType}"
            );
        }

        if (empty($action)) {
            Log::warning("OCPP message missing action", [
                'charge_point_id' => $chargePointId,
                'unique_id' => $uniqueId
            ]);
            return OcppErrorHandler::formationViolation($uniqueId, "Action field is required");
        }

        // Log incoming message
        $this->logMessage($chargePointId, 'received', $action, $payload);

        Log::info("Processing OCPP message", [
            'charge_point_id' => $chargePointId,
            'action' => $action,
            'unique_id' => $uniqueId
        ]);

        // Route to appropriate handler using match expression
        try {
            return match($action) {
                'BootNotification' => $this->handleBootNotification($chargePointId, $uniqueId, $payload),
                'StatusNotification' => $this->handleStatusNotification($chargePointId, $uniqueId, $payload),
                'TransactionEvent' => $this->handleTransactionEvent($chargePointId, $uniqueId, $payload),
                'MeterValues' => $this->handleMeterValues($chargePointId, $uniqueId, $payload),
                'Heartbeat' => $this->handleHeartbeat($chargePointId, $uniqueId, $payload),
                default => $this->handleUnsupportedAction($uniqueId, $action)
            };
        } catch (\Exception $e) {
            Log::error("Error processing OCPP message", [
                'charge_point_id' => $chargePointId,
                'action' => $action,
                'unique_id' => $uniqueId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return OcppErrorHandler::internalError(
                $uniqueId,
                "Internal error processing {$action}: {$e->getMessage()}"
            );
        }
    }

    /**
     * Handle unsupported OCPP actions
     *
     * @param string $uniqueId Message unique ID
     * @param string $action The unsupported action name
     * @return array OCPP error response
     */
    private function handleUnsupportedAction(string $uniqueId, string $action): array
    {
        Log::warning("Unsupported OCPP action requested", [
            'action' => $action,
            'unique_id' => $uniqueId
        ]);

        return OcppErrorHandler::notSupported($uniqueId, $action);
    }

    /**
     * Log OCPP message to database
     *
     * @param string $chargePointId Charge point identifier
     * @param string $direction Message direction ('received' or 'sent')
     * @param string $messageType OCPP action/message type
     * @param array|object $payload Message payload
     * @return void
     */
    private function logMessage(
        string $chargePointId,
        string $direction,
        string $messageType,
        array|object $payload
    ): void {
        try {
            // Convert stdClass to array for database storage
            $payloadArray = is_object($payload) ? (array)$payload : $payload;
            
            OcppMessageLog::create([
                'charge_point_id' => $chargePointId,
                'direction' => $direction,
                'message_type' => $messageType,
                'payload' => $payloadArray,
                'created_at' => now()
            ]);
        } catch (\Exception $e) {
            // Don't fail the main operation if logging fails
            Log::error("Failed to log OCPP message", [
                'charge_point_id' => $chargePointId,
                'direction' => $direction,
                'message_type' => $messageType,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle BootNotification message from charge point
     * 
     * Processes initial connection message from charge point, registering or updating
     * charger information in the database. Creates new charger records for unknown
     * charge points with 'Pending' status, or updates existing chargers with boot
     * information and sets status to 'Available'.
     *
     * @param string $chargePointId The charge point identifier
     * @param string $uniqueId Message unique ID for response correlation
     * @param array $payload BootNotification payload containing charging station info
     * @return array OCPP CallResult response with current time, heartbeat interval, and status
     */
    private function handleBootNotification(string $chargePointId, string $uniqueId, array $payload): array
    {
        Log::info("Processing BootNotification", [
            'charge_point_id' => $chargePointId,
            'unique_id' => $uniqueId,
            'payload' => $payload
        ]);

        try {
            // Find or create charger by charge_point_id
            $charger = Charger::where('charge_point_id', $chargePointId)->first();

            if (!$charger) {
                // Create new charger with Pending status
                // Note: station_id is nullable now (as of migration 2025_11_25_125812)
                // We can create chargers without a station and assign them later
                
                Log::info("Creating new charger record without station assignment", [
                    'charge_point_id' => $chargePointId
                ]);

                $charger = Charger::create([
                    'charge_point_id' => $chargePointId,
                    'station_id' => null, // Will be assigned by admin later
                    'status' => 'unavailable', // Start as unavailable, will be set to available after BootNotification
                    'model' => $payload['chargingStation']['model'] ?? null,
                    'vendor' => $payload['chargingStation']['vendorName'] ?? null,
                    'firmware_version' => $payload['chargingStation']['firmwareVersion'] ?? null,
                    'last_boot' => now(),
                    'last_seen' => now(),
                    'operational_status' => 'operational',
                    // Set default values for required fields
                    'connector_type' => 'Type2',
                    'power_output' => 0,
                    'fee' => 0.0,
                ]);

                Log::info("New charger created", [
                    'charger_id' => $charger->id,
                    'charge_point_id' => $chargePointId,
                    'station_id' => null
                ]);
            } else {
                // Update existing charger with boot information
                Log::info("Updating existing charger", [
                    'charger_id' => $charger->id,
                    'charge_point_id' => $chargePointId
                ]);

                $charger->update([
                    'model' => $payload['chargingStation']['model'] ?? $charger->model,
                    'vendor' => $payload['chargingStation']['vendorName'] ?? $charger->vendor,
                    'firmware_version' => $payload['chargingStation']['firmwareVersion'] ?? $charger->firmware_version,
                    'last_boot' => now(),
                    'last_seen' => now(),
                ]);
            }

            // Update status to available using ChargerStatusService
            $this->statusService->updateStatus(
                $charger->id,
                'available',
                'BootNotification received'
            );

            // Sync operational status with connection (now connected)
            $this->statusService->syncOperationalStatusWithConnection($charger->id, true);

            Log::info("BootNotification processed successfully", [
                'charger_id' => $charger->id,
                'charge_point_id' => $chargePointId,
                'status' => 'available',
                'operational_status' => $charger->fresh()->operational_status
            ]);

            // Return OCPP CallResult response
            // Format: [3, uniqueId, payload]
            $response = [
                3, // CallResult
                $uniqueId,
                [
                    'currentTime' => now()->toIso8601String(),
                    'interval' => 60, // Heartbeat interval in seconds
                    'status' => 'Accepted'
                ]
            ];
            
            // Log outgoing message (Requirement 13.2)
            $this->logMessage($chargePointId, 'sent', 'BootNotification', $response[2]);
            
            return $response;

        } catch (\Exception $e) {
            Log::error("Error processing BootNotification", [
                'charge_point_id' => $chargePointId,
                'unique_id' => $uniqueId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return OcppErrorHandler::internalError(
                $uniqueId,
                "Failed to process BootNotification: {$e->getMessage()}"
            );
        }
    }

    /**
     * Handle StatusNotification message from charge point
     * 
     * Processes connector status updates from charge point, mapping OCPP connector
     * status to analytics status and updating the charger record.
     *
     * @param string $chargePointId The charge point identifier
     * @param string $uniqueId Message unique ID for response correlation
     * @param array $payload StatusNotification payload containing EVSE ID, connector ID, and status
     * @return array OCPP CallResult response with empty confirmation
     */
    private function handleStatusNotification(string $chargePointId, string $uniqueId, array $payload): array
    {
        Log::info("Processing StatusNotification", [
            'charge_point_id' => $chargePointId,
            'unique_id' => $uniqueId,
            'payload' => $payload
        ]);

        try {
            // Find charger by charge_point_id
            $charger = Charger::where('charge_point_id', $chargePointId)->first();

            if (!$charger) {
                Log::error("Charger not found for StatusNotification", [
                    'charge_point_id' => $chargePointId,
                    'unique_id' => $uniqueId
                ]);
                
                return OcppErrorHandler::internalError(
                    $uniqueId,
                    "Charger not found for charge point ID: {$chargePointId}"
                );
            }

            // Extract EVSE ID, connector ID, and connector status from payload
            $evseId = $payload['evseId'] ?? null;
            $connectorId = $payload['connectorId'] ?? null;
            $connectorStatus = $payload['connectorStatus'] ?? null;

            if (!$connectorStatus) {
                Log::error("Missing connectorStatus in StatusNotification", [
                    'charge_point_id' => $chargePointId,
                    'unique_id' => $uniqueId,
                    'payload' => $payload
                ]);
                
                return OcppErrorHandler::formationViolation(
                    $uniqueId,
                    "Missing required field: connectorStatus"
                );
            }

            Log::info("StatusNotification details", [
                'charge_point_id' => $chargePointId,
                'charger_id' => $charger->id,
                'evse_id' => $evseId,
                'connector_id' => $connectorId,
                'connector_status' => $connectorStatus
            ]);

            // Map OCPP connector status to analytics status
            // Available -> available
            // Occupied -> unavailable (charger is in use, not available for new sessions)
            // Unavailable, Faulted -> unavailable
            $analyticsStatus = match($connectorStatus) {
                'Available' => 'available',
                'Occupied' => 'unavailable', // Occupied means unavailable for new users
                'Unavailable', 'Faulted' => 'unavailable',
                default => 'available' // Default to available for unknown statuses
            };

            // Update charger status via ChargerStatusService
            // The service will handle timestamp recording and logging
            $this->statusService->updateStatus(
                $charger->id,
                $analyticsStatus,
                "StatusNotification: {$connectorStatus}"
            );

            Log::info("StatusNotification processed successfully", [
                'charger_id' => $charger->id,
                'charge_point_id' => $chargePointId,
                'connector_status' => $connectorStatus,
                'analytics_status' => $analyticsStatus
            ]);

            // Return OCPP CallResult response with empty confirmation
            // Format: [3, uniqueId, {}]
            $response = [
                3, // CallResult
                $uniqueId,
                (object)[] // Empty object (will be serialized as {})
            ];
            
            // Log outgoing message (Requirement 13.2)
            $this->logMessage($chargePointId, 'sent', 'StatusNotification', $response[2]);
            
            return $response;

        } catch (\Exception $e) {
            Log::error("Error processing StatusNotification", [
                'charge_point_id' => $chargePointId,
                'unique_id' => $uniqueId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return OcppErrorHandler::internalError(
                $uniqueId,
                "Failed to process StatusNotification: {$e->getMessage()}"
            );
        }
    }

    /**
     * Handle TransactionEvent message from charge point
     * 
     * Processes transaction lifecycle events (Started, Updated, Ended) from charge point,
     * routing to ChargingSessionService for session management.
     * 
     *
     * @param string $chargePointId The charge point identifier
     * @param string $uniqueId Message unique ID for response correlation
     * @param array $payload TransactionEvent payload containing eventType, transactionInfo, and idToken
     * @return array OCPP CallResult response with empty confirmation
     */
    private function handleTransactionEvent(string $chargePointId, string $uniqueId, array $payload): array
    {
        Log::info("Processing TransactionEvent", [
            'charge_point_id' => $chargePointId,
            'unique_id' => $uniqueId,
            'payload' => $payload
        ]);

        try {
            // Find charger by charge_point_id
            $charger = Charger::where('charge_point_id', $chargePointId)->first();

            if (!$charger) {
                Log::error("Charger not found for TransactionEvent", [
                    'charge_point_id' => $chargePointId,
                    'unique_id' => $uniqueId
                ]);
                
                return OcppErrorHandler::internalError(
                    $uniqueId,
                    "Charger not found for charge point ID: {$chargePointId}"
                );
            }

            // Extract eventType, transactionId, and idToken from payload
            $eventType = $payload['eventType'] ?? null;
            $transactionId = $payload['transactionInfo']['transactionId'] ?? null;
            $idToken = $payload['idToken']['idToken'] ?? null;

            // Validate required fields
            if (!$eventType) {
                Log::error("Missing eventType in TransactionEvent", [
                    'charge_point_id' => $chargePointId,
                    'unique_id' => $uniqueId,
                    'payload' => $payload
                ]);
                
                return OcppErrorHandler::formationViolation(
                    $uniqueId,
                    "Missing required field: eventType"
                );
            }

            if (!$transactionId) {
                Log::error("Missing transactionId in TransactionEvent", [
                    'charge_point_id' => $chargePointId,
                    'unique_id' => $uniqueId,
                    'payload' => $payload
                ]);
                
                return OcppErrorHandler::formationViolation(
                    $uniqueId,
                    "Missing required field: transactionInfo.transactionId"
                );
            }

            Log::info("TransactionEvent details", [
                'charge_point_id' => $chargePointId,
                'charger_id' => $charger->id,
                'event_type' => $eventType,
                'transaction_id' => $transactionId,
                'id_token' => $idToken
            ]);

            // Route to ChargingSessionService based on eventType
            match($eventType) {
                'Started' => $this->sessionService->startSession($charger, $transactionId, $idToken, $payload),
                'Updated' => $this->sessionService->updateSession($transactionId, $payload),
                'Ended' => $this->sessionService->endSession($transactionId, $payload),
                default => Log::warning("Unknown TransactionEvent type", [
                    'event_type' => $eventType,
                    'charge_point_id' => $chargePointId,
                    'transaction_id' => $transactionId
                ])
            };

            Log::info("TransactionEvent processed successfully", [
                'charger_id' => $charger->id,
                'charge_point_id' => $chargePointId,
                'event_type' => $eventType,
                'transaction_id' => $transactionId
            ]);

            // Return empty confirmation
            // Format: [3, uniqueId, {}]
            $response = [
                3, // CallResult
                $uniqueId,
                (object)[] // Empty object (will be serialized as {})
            ];
            
            // Log outgoing message (Requirement 13.2)
            $this->logMessage($chargePointId, 'sent', 'TransactionEvent', $response[2]);
            
            return $response;

        } catch (\Exception $e) {
            Log::error("Error processing TransactionEvent", [
                'charge_point_id' => $chargePointId,
                'unique_id' => $uniqueId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return OcppErrorHandler::internalError(
                $uniqueId,
                "Failed to process TransactionEvent: {$e->getMessage()}"
            );
        }
    }

    /**
     * Handle MeterValues message from charge point
     * 
     * Processes meter value updates from charge point, extracting transaction ID
     * and meter value samples, then routing to ChargingSessionService for session updates.
     * 
     *
     * @param string $chargePointId The charge point identifier
     * @param string $uniqueId Message unique ID for response correlation
     * @param array $payload MeterValues payload containing EVSE ID, transaction ID, and meter value samples
     * @return array OCPP CallResult response with empty confirmation
     */
    private function handleMeterValues(string $chargePointId, string $uniqueId, array $payload): array
    {
        Log::info("Processing MeterValues", [
            'charge_point_id' => $chargePointId,
            'unique_id' => $uniqueId,
            'payload' => $payload
        ]);

        try {
            // Extract transaction ID from payload
            $transactionId = $payload['transactionId'] ?? null;

            if (!$transactionId) {
                Log::error("Missing transactionId in MeterValues", [
                    'charge_point_id' => $chargePointId,
                    'unique_id' => $uniqueId,
                    'payload' => $payload
                ]);
                
                return OcppErrorHandler::formationViolation(
                    $uniqueId,
                    "Missing required field: transactionId"
                );
            }

            // Extract EVSE ID (optional, for logging)
            $evseId = $payload['evseId'] ?? null;

            Log::info("MeterValues details", [
                'charge_point_id' => $chargePointId,
                'transaction_id' => $transactionId,
                'evse_id' => $evseId,
                'meter_value_count' => count($payload['meterValue'] ?? [])
            ]);

            // Call ChargingSessionService.updateSession()
            // This method handles:
            // - Extracting meter value samples (Requirement 5.2)
            // - Updating energy consumed (Requirement 5.3)
            // - Updating charging percentage/SoC (Requirement 5.4)
            // - Calculating estimated completion time (Requirement 5.5)
            // - Broadcasting progress updates (Requirement 5.7)
            $this->sessionService->updateSession($transactionId, $payload);

            Log::info("MeterValues processed successfully", [
                'charge_point_id' => $chargePointId,
                'transaction_id' => $transactionId
            ]);

            // Return empty confirmation (Requirement 5.6)
            // Format: [3, uniqueId, {}]
            $response = [
                3, // CallResult
                $uniqueId,
                (object)[] // Empty object (will be serialized as {})
            ];
            
            // Log outgoing message (Requirement 13.2)
            $this->logMessage($chargePointId, 'sent', 'MeterValues', $response[2]);
            
            return $response;

        } catch (\Exception $e) {
            Log::error("Error processing MeterValues", [
                'charge_point_id' => $chargePointId,
                'unique_id' => $uniqueId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return OcppErrorHandler::internalError(
                $uniqueId,
                "Failed to process MeterValues: {$e->getMessage()}"
            );
        }
    }

    /**
     * Handle Heartbeat message from charge point
     * 
     * Processes periodic heartbeat messages from charge point to maintain connection
     * and synchronize time. Updates the last_seen timestamp in OcppConnection to
     * track connectivity status.
     *
     * Requirements:
     * - 6.1: Message validation (handled by router)
     * - 6.2: Update last_seen timestamp in OcppConnection
     * - 6.3: Respond with current server time
     * - 6.6: Log heartbeat event for monitoring
     *
     * @param string $chargePointId The charge point identifier
     * @param string $uniqueId Message unique ID for response correlation
     * @param array $payload Heartbeat payload (typically empty)
     * @return array OCPP CallResult response with current server time
     */
    private function handleHeartbeat(string $chargePointId, string $uniqueId, array $payload): array
    {
        Log::info("Processing Heartbeat", [
            'charge_point_id' => $chargePointId,
            'unique_id' => $uniqueId
        ]);

        try {
            // Update last_seen timestamp in OcppConnection (Requirement 6.2)
            OcppConnection::where('charge_point_id', $chargePointId)
                ->update(['last_seen' => now()]);

            Log::info("Heartbeat processed successfully", [
                'charge_point_id' => $chargePointId,
                'last_seen' => now()->toIso8601String()
            ]);

            // Return OCPP CallResult response with current server time (Requirement 6.3)
            // Format: [3, uniqueId, payload]
            $response = [
                3, // CallResult
                $uniqueId,
                [
                    'currentTime' => now()->toIso8601String()
                ]
            ];
            
            // Log outgoing message (Requirement 13.2)
            $this->logMessage($chargePointId, 'sent', 'Heartbeat', $response[2]);
            
            return $response;

        } catch (\Exception $e) {
            Log::error("Error processing Heartbeat", [
                'charge_point_id' => $chargePointId,
                'unique_id' => $uniqueId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return OcppErrorHandler::internalError(
                $uniqueId,
                "Failed to process Heartbeat: {$e->getMessage()}"
            );
        }
    }

    /**
     * Handle charge point disconnection
     * 
     * Processes charge point disconnection by marking the charger as Offline,
     * updating the OcppConnection status to 'disconnected', and logging the event.
     *
     * @param string $chargePointId The charge point identifier
     * @return void
     */
    public function handleDisconnection(string $chargePointId): void
    {
        Log::info("Processing charge point disconnection", [
            'charge_point_id' => $chargePointId
        ]);

        try {
            // Find charger by charge_point_id
            $charger = Charger::where('charge_point_id', $chargePointId)->first();

            if (!$charger) {
                Log::warning("Charger not found for disconnection", [
                    'charge_point_id' => $chargePointId
                ]);
                return;
            }

            // Mark charger analytics status as offline
            $this->statusService->updateStatus(
                $charger->id,
                'offline',
                'Charge point disconnected'
            );

            // Sync operational status with connection (now disconnected)
            $this->statusService->syncOperationalStatusWithConnection($charger->id, false);

            // Update OcppConnection status to 'disconnected' 
            OcppConnection::where('charge_point_id', $chargePointId)
                ->update([
                    'status' => 'disconnected',
                    'last_seen' => now()
                ]);

            // Log disconnection event 
            Log::info("Charge point disconnection processed successfully", [
                'charge_point_id' => $chargePointId,
                'charger_id' => $charger->id,
                'status' => 'offline',
                'operational_status' => $charger->fresh()->operational_status,
                'timestamp' => now()->toIso8601String()
            ]);

        } catch (\Exception $e) {
            Log::error("Error processing charge point disconnection", [
                'charge_point_id' => $chargePointId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}
