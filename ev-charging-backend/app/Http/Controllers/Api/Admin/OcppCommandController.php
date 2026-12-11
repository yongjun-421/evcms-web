<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\Ocpp\OcppCommandService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * OCPP Command Controller (Admin API)
 * 
 * Provides HTTP API endpoints for administrators to send OCPP commands
 * to charge points for remote control and management.
 * 
 * Requirements:
 * - 16.1: Remote start command endpoint
 * - 16.2: Remote stop command endpoint
 * - 16.3: Reset command endpoint
 * - 16.7: Connection status endpoint
 */
class OcppCommandController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @param OcppCommandService $commandService
     */
    public function __construct(
        private OcppCommandService $commandService
    ) {}

    /**
     * Send remote start command to a charge point
     * 
     * Validates the request parameters and sends a RequestStartTransaction
     * command to the specified charger via OCPP 2.0.1 protocol.
     * 
     * Requirements:
     * - 16.1: Send RequestStartTransaction to charge point
     * - 16.4: Validate charge point is connected
     * - 16.5: Return appropriate error if offline
     * - 16.6: Log admin action with user ID
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function remoteStart(Request $request): JsonResponse
    {
        // Validate request parameters
        $validated = $request->validate([
            'charger_id' => 'required|integer|exists:chargers,id',
            'id_token' => 'required|string|max:255',
            'evse_id' => 'nullable|integer|min:1',
        ]);

        $chargerId = $validated['charger_id'];
        $idToken = $validated['id_token'];
        $evseId = $validated['evse_id'] ?? 1;

        // Get the charger
        $charger = \App\Models\Charger::find($chargerId);

        if (!$charger) {
            return response()->json([
                'success' => false,
                'message' => 'Charger not found'
            ], 404);
        }

        try {
            // Call OcppCommandService.sendRemoteStart()
            $result = $this->commandService->sendRemoteStart($charger, $idToken, $evseId);

            // Log admin action with user ID (Requirement 16.6)
            \Illuminate\Support\Facades\Log::info("Admin remote start command sent", [
                'admin_id' => $request->user()->id,
                'admin_email' => $request->user()->email,
                'charger_id' => $chargerId,
                'charge_point_id' => $charger->charge_point_id,
                'id_token' => $idToken,
                'evse_id' => $evseId,
                'result' => $result
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Remote start command sent successfully',
                'data' => $result
            ]);

        } catch (\Exception $e) {
            // Log admin action failure (Requirement 16.6)
            \Illuminate\Support\Facades\Log::error("Admin remote start command failed", [
                'admin_id' => $request->user()->id,
                'admin_email' => $request->user()->email,
                'charger_id' => $chargerId,
                'charge_point_id' => $charger->charge_point_id ?? null,
                'error' => $e->getMessage()
            ]);

            // Return error response (Requirements 16.4, 16.5)
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 503);
        }
    }

    /**
     * Send remote stop command to a charge point
     * 
     * Validates the session ID and sends a RequestStopTransaction
     * command to stop the active charging session.
     * 
     * Requirements:
     * - 16.2: Send RequestStopTransaction to charge point
     * - 16.4: Validate charge point is connected
     * - 16.5: Return appropriate error if offline
     * - 16.6: Log admin action with user ID
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function remoteStop(Request $request): JsonResponse
    {
        // Validate request parameters
        $validated = $request->validate([
            'session_id' => 'required|integer|exists:charging_sessions,id',
        ]);

        $sessionId = $validated['session_id'];

        // Get the charging session
        $session = \App\Models\ChargingSession::with('charger')->find($sessionId);

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'Charging session not found'
            ], 404);
        }

        // Verify session is active
        if ($session->status !== 'Active') {
            return response()->json([
                'success' => false,
                'message' => 'Session is not active (current status: ' . $session->status . ')'
            ], 400);
        }

        try {
            // Call OcppCommandService.sendRemoteStop()
            $result = $this->commandService->sendRemoteStop($session);

            // Log admin action with user ID (Requirement 16.6)
            \Illuminate\Support\Facades\Log::info("Admin remote stop command sent", [
                'admin_id' => $request->user()->id,
                'admin_email' => $request->user()->email,
                'session_id' => $sessionId,
                'transaction_id' => $session->transaction_id,
                'charger_id' => $session->charger_id,
                'charge_point_id' => $session->charger->charge_point_id,
                'result' => $result
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Remote stop command sent successfully',
                'data' => $result
            ]);

        } catch (\Exception $e) {
            // Log admin action failure (Requirement 16.6)
            \Illuminate\Support\Facades\Log::error("Admin remote stop command failed", [
                'admin_id' => $request->user()->id,
                'admin_email' => $request->user()->email,
                'session_id' => $sessionId,
                'transaction_id' => $session->transaction_id ?? null,
                'charger_id' => $session->charger_id ?? null,
                'error' => $e->getMessage()
            ]);

            // Return error response (Requirements 16.4, 16.5)
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 503);
        }
    }

    /**
     * Send reset command to a charge point
     * 
     * Validates the charger ID and sends a Reset command to restart
     * the charge point for maintenance or troubleshooting.
     * 
     * Requirements:
     * - 16.3: Send Reset command to charge point
     * - 16.4: Validate charge point is connected
     * - 16.5: Return appropriate error if offline
     * - 16.6: Log admin action with user ID
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function reset(Request $request): JsonResponse
    {
        // Validate request parameters
        $validated = $request->validate([
            'charger_id' => 'required|integer|exists:chargers,id',
            'type' => 'nullable|string|in:Immediate,OnIdle',
        ]);

        $chargerId = $validated['charger_id'];
        $resetType = $validated['type'] ?? 'Immediate';

        // Get the charger
        $charger = \App\Models\Charger::find($chargerId);

        if (!$charger) {
            return response()->json([
                'success' => false,
                'message' => 'Charger not found'
            ], 404);
        }

        try {
            // Call OcppCommandService.sendReset()
            $result = $this->commandService->sendReset($charger, $resetType);

            // Log admin action with user ID (Requirement 16.6)
            \Illuminate\Support\Facades\Log::info("Admin reset command sent", [
                'admin_id' => $request->user()->id,
                'admin_email' => $request->user()->email,
                'charger_id' => $chargerId,
                'charge_point_id' => $charger->charge_point_id,
                'reset_type' => $resetType,
                'result' => $result
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Reset command sent successfully',
                'data' => $result
            ]);

        } catch (\Exception $e) {
            // Log admin action failure (Requirement 16.6)
            \Illuminate\Support\Facades\Log::error("Admin reset command failed", [
                'admin_id' => $request->user()->id,
                'admin_email' => $request->user()->email,
                'charger_id' => $chargerId,
                'charge_point_id' => $charger->charge_point_id ?? null,
                'reset_type' => $resetType,
                'error' => $e->getMessage()
            ]);

            // Return error response (Requirements 16.4, 16.5)
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 503);
        }
    }

    /**
     * Get connection status for a charge point
     * 
     * Retrieves the OCPP connection status and details for the specified charger,
     * including connection state, last seen timestamp, and online status.
     * 
     * Requirements:
     * - 16.7: Return connection details for charge point
     *
     * @param int $id The charger ID
     * @return JsonResponse
     */
    public function connectionStatus(int $id): JsonResponse
    {
        // Get the charger with OCPP connection
        $charger = \App\Models\Charger::with('ocppConnection')->find($id);

        if (!$charger) {
            return response()->json([
                'success' => false,
                'message' => 'Charger not found'
            ], 404);
        }

        // Get OCPP connection details
        $connection = $charger->ocppConnection;

        // Build response data
        $connectionData = [
            'charger_id' => $charger->id,
            'charge_point_id' => $charger->charge_point_id,
            'is_online' => $charger->isOnline(),
            'status' => $charger->status,
            'operational_status' => $charger->operational_status,
        ];

        if ($connection) {
            $connectionData['connection'] = [
                'status' => $connection->status,
                'last_seen' => $connection->last_seen?->toIso8601String(),
                'last_seen_human' => $connection->last_seen?->diffForHumans(),
                'created_at' => $connection->created_at?->toIso8601String(),
                'updated_at' => $connection->updated_at?->toIso8601String(),
            ];
        } else {
            $connectionData['connection'] = null;
            $connectionData['message'] = 'No OCPP connection record found for this charger';
        }

        // Add charger details
        $connectionData['charger_details'] = [
            'model' => $charger->model,
            'vendor' => $charger->vendor,
            'firmware_version' => $charger->firmware_version,
            'last_boot' => $charger->last_boot?->toIso8601String(),
            'last_seen' => $charger->last_seen?->toIso8601String(),
        ];

        return response()->json([
            'success' => true,
            'data' => $connectionData
        ]);
    }
}
