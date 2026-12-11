<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Workerman\Worker;
use App\Models\OcppConnection;
use App\Services\Ocpp\OcppMessageService;
use App\Services\Ocpp\OcppSchemaValidator;
use App\Services\Ocpp\OcppErrorHandler;
use Illuminate\Support\Facades\Log;

class StartOCPPServer extends Command
{
    protected $signature = 'ocpp:serve {action=start} {--d}';
    protected $description = 'Start the OCPP 2.0.1 WebSocket Server';

    /**
     * OCPP Message Service for handling OCPP protocol messages
     *
     * @var OcppMessageService
     */
    private OcppMessageService $messageService;

    /**
     * OCPP Schema Validator for validating OCPP messages
     *
     * @var OcppSchemaValidator
     */
    private OcppSchemaValidator $schemaValidator;

    /**
     * OCPP Command Service for sending remote commands to charge points
     *
     * @var \App\Services\Ocpp\OcppCommandService
     */
    private \App\Services\Ocpp\OcppCommandService $commandService;

    /**
     * Array to track active WebSocket connections by charge point ID
     * Format: ['chargePointId' => $connection]
     *
     * @var array
     */
    private array $connections = [];

    /**
     * Create a new command instance
     *
     * @param OcppMessageService $messageService Service for handling OCPP messages
     * @param OcppSchemaValidator $schemaValidator Service for validating OCPP messages
     * @param \App\Services\Ocpp\OcppCommandService $commandService Service for sending remote commands
     * @return void
     */
    public function __construct(
        OcppMessageService $messageService,
        OcppSchemaValidator $schemaValidator,
        \App\Services\Ocpp\OcppCommandService $commandService
    ) {
        parent::__construct();
        $this->messageService = $messageService;
        $this->schemaValidator = $schemaValidator;
        $this->commandService = $commandService;
        
        // Share the connections array with the command service
        // This allows the command service to send messages to connected charge points
        $this->commandService->setConnections($this->connections);
    }

    public function handle()
    {
        // LISTEN ON PORT 6002 (The Proxy connects here)
        $worker = new Worker("websocket://0.0.0.0:6002"); 
        $worker->count = 1;

        // Set up periodic timers
        $worker->onWorkerStart = function ($worker) {
            // Check for stale connections every 60 seconds
            \Workerman\Timer::add(60, function () {
                $this->checkStaleConnections();
            });
            
            // Poll for pending commands every 2 seconds
            \Workerman\Timer::add(2, function () {
                $this->processPendingCommands();
            });
        };

        // Handle WebSocket handshake to negotiate OCPP subprotocol
        $worker->onWebSocketConnect = function ($connection, $http_buffer) {
            // The VCP sends: Sec-WebSocket-Protocol: ocpp2.0.1
            // We need to respond with the same subprotocol
            
            // Extract the requested subprotocol from the HTTP headers
            if (preg_match('/Sec-WebSocket-Protocol:\s*([^\r\n]+)/i', $http_buffer, $matches)) {
                $requestedProtocol = trim($matches[1]);
                
                // Accept OCPP protocols (handle comma-separated list)
                $protocols = array_map('trim', explode(',', $requestedProtocol));
                
                foreach ($protocols as $protocol) {
                    if (in_array($protocol, ['ocpp2.0.1', 'ocpp2.0', 'ocpp1.6'])) {
                        // Send the Sec-WebSocket-Protocol header in the handshake response
                        // This must be done by setting the websocketType property with the full header
                        $connection->websocketType = "\x0d\x0aSec-WebSocket-Protocol: {$protocol}";
                        echo "WebSocket connected with protocol: {$protocol}\n";
                        break;
                    }
                }
            }
            
            // Extract charge point ID from WebSocket path
            // Expected format: ws://host:port/ocpp/{chargePointId}
            // or: ws://host:port/{chargePointId}
            if (preg_match('/GET\s+\/(?:ocpp\/)?([^\s\?\/]+)/i', $http_buffer, $matches)) {
                $chargePointId = trim($matches[1]);
                
                // Store charge point ID on connection object
                $connection->chargePointId = $chargePointId;
                $this->connections[$chargePointId] = $connection;
                
                // IMPORTANT: Also add to OcppCommandService static connections
                // This allows HTTP requests to send commands to this connection
                \App\Services\Ocpp\OcppCommandService::addConnection($chargePointId, $connection);
                
                // Create/update connection record
                OcppConnection::updateOrCreate(
                    ['charge_point_id' => $chargePointId],
                    [
                        'status' => 'connected',
                        'last_seen' => now()
                    ]
                );
                
                echo "Charge point connected: {$chargePointId}\n";
                
                Log::info("Charge point connected via WebSocket", [
                    'charge_point_id' => $chargePointId,
                    'timestamp' => now()->toIso8601String()
                ]);
            }
        };

        $worker->onConnect = function ($connection) {
            echo "Proxy connected (OCPP 2.0.1 Mode)\n";
        };

        $worker->onMessage = function ($connection, $data) {
            try {
                // Decode the OCPP message
                $message = json_decode($data, true);
                
                // Basic validation
                if (!is_array($message) || count($message) < 2) {
                    return;
                }
                
                $messageType = $message[0];
                $uniqueId = $message[1];
                
                // Get charge point ID from connection
                $chargePointId = $this->getChargePointId($connection);
                
                // If no charge point ID, log error and skip processing
                if (!$chargePointId) {
                    Log::error("Received message from connection without charge point ID");
                    echo "Error: No charge point ID for connection\n";
                    return;
                }
                
                // Update last_seen timestamp for this connection
                OcppConnection::where('charge_point_id', $chargePointId)
                    ->update(['last_seen' => now()]);
                
                // Handle different message types
                if ($messageType === 2) {
                    // Type 2: Call (request from charge point)
                    $action = $message[2] ?? '';
                    echo "Received Action: $action\n";
                    
                    // Call OcppMessageService.handleMessage() to process the message
                    $response = $this->messageService->handleMessage($chargePointId, $message);

                    // Send response back to charge point
                    $connection->send(json_encode($response));
                    
                    echo " >> Response sent for $action\n";
                    
                } elseif ($messageType === 3) {
                    // Type 3: CallResult (response to our command)
                    $payload = $message[2] ?? [];
                    echo "Received CallResult for message ID: $uniqueId\n";
                    
                    Log::info("Received CallResult from charge point", [
                        'charge_point_id' => $chargePointId,
                        'message_id' => $uniqueId,
                        'payload' => $payload
                    ]);
                    
                    // Update pending command status to 'completed'
                    \App\Models\OcppPendingCommand::where('message_id', $uniqueId)
                        ->where('charge_point_id', $chargePointId)
                        ->update([
                            'status' => 'completed',
                            'response' => $payload
                        ]);
                    
                } elseif ($messageType === 4) {
                    // Type 4: CallError (error response to our command)
                    $errorCode = $message[2] ?? '';
                    $errorDescription = $message[3] ?? '';
                    echo "Received CallError for message ID: $uniqueId - $errorCode: $errorDescription\n";
                    
                    Log::warning("Received CallError from charge point", [
                        'charge_point_id' => $chargePointId,
                        'message_id' => $uniqueId,
                        'error_code' => $errorCode,
                        'error_description' => $errorDescription
                    ]);
                    
                    // Update pending command status to 'failed'
                    \App\Models\OcppPendingCommand::where('message_id', $uniqueId)
                        ->where('charge_point_id', $chargePointId)
                        ->update([
                            'status' => 'failed',
                            'error' => "$errorCode: $errorDescription"
                        ]);
                }

            } catch (\Exception $e) {
                // Handle any unexpected errors with InternalError
                Log::error("Error processing OCPP message", [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                    'data' => $data ?? null
                ]);

                // Try to extract uniqueId for error response
                $uniqueId = 'unknown';
                try {
                    $msg = json_decode($data, true);
                    if (is_array($msg) && isset($msg[1])) {
                        $uniqueId = $msg[1];
                    }
                } catch (\Exception $parseError) {
                    // Ignore parse errors, use 'unknown' uniqueId
                }

                // Send InternalError response using helper method
                $this->sendError(
                    $connection,
                    $uniqueId,
                    OcppErrorHandler::ERROR_INTERNAL_ERROR,
                    "Internal error processing message: {$e->getMessage()}"
                );
            }
        };

        $worker->onClose = function ($connection) {
            // Get charge_point_id from connection
            $chargePointId = $this->getChargePointId($connection);
            
            if (!$chargePointId) {
                Log::warning("Connection closed without valid charge point ID");
                return;
            }
            
            // Update OcppConnection status to 'disconnected'
            OcppConnection::where('charge_point_id', $chargePointId)
                ->update([
                    'status' => 'disconnected',
                    'last_seen' => now()
                ]);
            
            // Call OcppMessageService.handleDisconnection()
            $this->messageService->handleDisconnection($chargePointId);
            
            // Remove from connections array
            unset($this->connections[$chargePointId]);
            
            // IMPORTANT: Also remove from OcppCommandService static connections
            \App\Services\Ocpp\OcppCommandService::removeConnection($chargePointId);
            
            // Log disconnection event
            Log::info("Charge point disconnected", [
                'charge_point_id' => $chargePointId,
                'timestamp' => now()->toIso8601String()
            ]);
            
            echo "Charge point disconnected: {$chargePointId}\n";
        };

        echo "Starting OCPP Server on port 6002...\n";
        Worker::runAll();
    }

    /**
     * Get charge point ID from an active connection
     * Retrieves the charge point ID that was stored during WebSocket connection
     *
     * @param mixed $connection Workerman connection object
     * @return string|null The charge point ID or null if not found
     */
    private function getChargePointId($connection): ?string
    {
        // First try to get from connection object property (set during onWebSocketConnect)
        if (isset($connection->chargePointId)) {
            return $connection->chargePointId;
        }
        
        // Fallback: search through connections array to find matching connection
        foreach ($this->connections as $chargePointId => $conn) {
            if ($conn === $connection) {
                return $chargePointId;
            }
        }
        
        return null;
    }

    /**
     * Validate OCPP message format
     * Checks if message is a valid OCPP Call message (type 2)
     *
     * @param mixed $message Decoded JSON message
     * @return bool True if valid OCPP message format
     */
    private function isValidOcppMessage($message): bool
    {
        // Message must be an array
        if (!is_array($message)) {
            return false;
        }

        // Message must have at least 3 elements: [messageType, uniqueId, action]
        // and optionally 4 elements: [messageType, uniqueId, action, payload]
        if (count($message) < 3 || count($message) > 4) {
            return false;
        }

        // First element must be message type (2 = Call)
        if (!isset($message[0]) || $message[0] !== 2) {
            return false;
        }

        // Second element must be unique ID (string)
        if (!isset($message[1]) || !is_string($message[1])) {
            return false;
        }

        // Third element must be action (string)
        if (!isset($message[2]) || !is_string($message[2])) {
            return false;
        }

        // Fourth element (if present) must be payload (array/object)
        if (isset($message[3]) && !is_array($message[3])) {
            return false;
        }

        return true;
    }

    /**
     * Send OCPP error response to charge point
     * Wraps OcppErrorHandler and sends the error through the WebSocket connection
     *
     * @param mixed $connection Workerman connection object
     * @param string $uniqueId Message unique ID
     * @param string $errorCode OCPP error code (e.g., 'FormationViolation', 'InternalError')
     * @param string $errorDescription Custom error description (optional)
     * @param array $errorDetails Additional error details (optional)
     * @return void
     */
    private function sendError(
        $connection,
        string $uniqueId,
        string $errorCode,
        string $errorDescription = '',
        array $errorDetails = []
    ): void {
        // Create OCPP error response using OcppErrorHandler
        $errorResponse = OcppErrorHandler::sendError(
            $uniqueId,
            $errorCode,
            $errorDescription,
            $errorDetails
        );

        // Send error response through WebSocket connection
        try {
            $connection->send(json_encode($errorResponse));
            
            Log::info("OCPP error sent", [
                'unique_id' => $uniqueId,
                'error_code' => $errorCode,
                'charge_point_id' => $this->getChargePointId($connection)
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to send OCPP error response", [
                'error' => $e->getMessage(),
                'unique_id' => $uniqueId,
                'error_code' => $errorCode
            ]);
        }
    }

    /**
     * Check for stale connections and mark chargers as offline
     * Implements periodic check for connections that haven't sent heartbeat in 5 minutes
     * 
     * Requirements: 6.4, 14.6
     * - Requirement 6.4: Mark charger as Offline when no heartbeat for 5 minutes
     * - Requirement 14.6: Close idle connections after 5 minutes without heartbeat
     *
     * @return void
     */
    private function checkStaleConnections(): void
    {
        try {
            // Get all connections that haven't been seen in the last 5 minutes
            $staleThreshold = now()->subMinutes(5);
            
            $staleConnections = OcppConnection::where('status', 'connected')
                ->where('last_seen', '<', $staleThreshold)
                ->get();
            
            foreach ($staleConnections as $ocppConnection) {
                $chargePointId = $ocppConnection->charge_point_id;
                
                Log::warning("Stale connection detected - no heartbeat for 5 minutes", [
                    'charge_point_id' => $chargePointId,
                    'last_seen' => $ocppConnection->last_seen->toIso8601String(),
                    'threshold' => $staleThreshold->toIso8601String()
                ]);
                
                // Mark charger as Offline and sync operational status via message service
                $this->messageService->handleDisconnection($chargePointId);
                
                // Update connection status to disconnected
                $ocppConnection->update([
                    'status' => 'disconnected',
                    'last_seen' => now()
                ]);
                
                // Close the WebSocket connection if it still exists
                if (isset($this->connections[$chargePointId])) {
                    try {
                        $this->connections[$chargePointId]->close();
                        unset($this->connections[$chargePointId]);
                        
                        Log::info("Closed stale WebSocket connection", [
                            'charge_point_id' => $chargePointId
                        ]);
                    } catch (\Exception $e) {
                        Log::error("Failed to close stale connection", [
                            'charge_point_id' => $chargePointId,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
                
                echo "Stale connection closed: {$chargePointId} (no heartbeat for 5 minutes)\n";
            }
            
            // Log periodic check if there are no stale connections (for monitoring)
            if ($staleConnections->isEmpty()) {
                Log::debug("Connection timeout check completed - no stale connections found", [
                    'active_connections' => count($this->connections),
                    'threshold' => $staleThreshold->toIso8601String()
                ]);
            }
            
        } catch (\Exception $e) {
            Log::error("Error checking for stale connections", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }


    /**
     * Process pending OCPP commands from database
     * 
     * Polls the ocpp_pending_commands table for commands that need to be sent
     * to charge points via WebSocket.
     *
     * @return void
     */
    private function processPendingCommands(): void
    {
        try {
            // Get all pending commands
            $pendingCommands = \App\Models\OcppPendingCommand::where('status', 'pending')
                ->orderBy('created_at', 'asc')
                ->limit(10) // Process max 10 commands per poll
                ->get();
            
            foreach ($pendingCommands as $command) {
                // Get the WebSocket connection for this charge point
                $connection = $this->connections[$command->charge_point_id] ?? null;
                
                if (!$connection) {
                    Log::warning("Cannot send command - charge point not connected", [
                        'command_id' => $command->id,
                        'charge_point_id' => $command->charge_point_id,
                        'command' => $command->command
                    ]);
                    
                    // Mark as failed if command is older than 30 seconds
                    if ($command->created_at->lt(now()->subSeconds(30))) {
                        $command->update([
                            'status' => 'failed',
                            'error' => 'Charge point not connected'
                        ]);
                    }
                    continue;
                }
                
                // Build OCPP message
                $message = [
                    2, // Call message type
                    $command->message_id,
                    $command->command,
                    $command->payload
                ];
                
                try {
                    // Send via WebSocket
                    $connection->send(json_encode($message));
                    
                    // Mark as sent
                    $command->update(['status' => 'sent']);
                    
                    Log::info("Pending command sent to charge point", [
                        'command_id' => $command->id,
                        'charge_point_id' => $command->charge_point_id,
                        'command' => $command->command,
                        'message_id' => $command->message_id
                    ]);
                    
                    echo "Sent pending command: {$command->command} to {$command->charge_point_id}\n";
                    
                } catch (\Exception $e) {
                    Log::error("Failed to send pending command", [
                        'command_id' => $command->id,
                        'charge_point_id' => $command->charge_point_id,
                        'command' => $command->command,
                        'error' => $e->getMessage()
                    ]);
                    
                    $command->update([
                        'status' => 'failed',
                        'error' => $e->getMessage()
                    ]);
                }
            }
            
        } catch (\Exception $e) {
            Log::error("Error processing pending commands", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}
