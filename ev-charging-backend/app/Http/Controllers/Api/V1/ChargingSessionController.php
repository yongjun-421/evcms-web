<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Ocpp\OcppCommandService;
use App\Services\V1\PaymentService;
use App\Http\Requests\V1\ChargingSessionRequest;
use App\Http\Requests\V1\StopChargingSessionRequest;
use App\Http\Requests\V1\RemoteStartChargingRequest;
use App\Http\Requests\V1\RemoteStopChargingRequest;
use App\Models\Charger;
use App\Models\ChargingSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use SebastianBergmann\Environment\Console;
use App\Models\Reservation;
use function Symfony\Component\Clock\now;
use App\Services\V1\PushNotificationService;

/**
 * Charging Session Controller
 * 
 * Handles mobile app API endpoints for charging session management.
 * Provides functionality for users to view active sessions, session history,
 * and remotely start/stop charging sessions.
 * 
 */
class ChargingSessionController extends Controller
{
    /**
     * Create a new ChargingSessionController instance
     * 
     * @param OcppCommandService $commandService Service for sending OCPP commands to chargers
     */
    public function __construct(
        private OcppCommandService $commandService,
        private PaymentService $paymentService
    ) {}

    // =========================================================================
    // Manual Charging Session Management
    // =========================================================================

    /**
     * Get all charging sessions for authenticated user 
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $id = auth()->id();
        $chargingSessions = ChargingSession::where('member_id', $id)
            ->where('status', 'completed')
            ->with(['charger.station', 'vehicle.model.brand'])
            ->latest()
            ->get();

        return response()->json($chargingSessions, 200);
    }

    /**
     * Get ongoing charging session for authenticated user
     * 
     * @return JsonResponse
     */
    public function getOngoing(): JsonResponse
    {
        $id = auth()->id();
        $chargingSession = ChargingSession::where('member_id', $id)
            ->where('status', 'active')
            ->with(['charger.station', 'vehicle.model.brand'])
            ->first();


        if (!$chargingSession) {
            return response()->json(['message' => 'No ongoing session found'], 200);
        }

        return response()->json($chargingSession, 200);
    }

    /**
     * Get specific charging session by ID (Legacy)
     * 
     * @param int $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        $session = ChargingSession::where('member_id', auth()->id())
            ->with(['charger.station', 'vehicle.model.brand'])
            ->findOrFail($id);

        return response()->json($session->toArray() + ['can_pay' => $session->canPay()]);
    }

    /**
     * Start a new charging session manually
     * 
     * @param ChargingSessionRequest $request
     * @return JsonResponse
     */
    public function store(ChargingSessionRequest $request): JsonResponse
    {
        $data = $request->validated();

        $newSession = ChargingSession::create([
            'member_id' => auth()->id(),
            'charger_id' => $data['charger_id'],
            'vehicle_id' => $data['vehicle_id'],
            'start_time' => now(),
            'end_time' => now(),
            'start_battery_percent' => $data['start_battery_percent'],
            'end_battery_percent' => 0,
            'energy_consumed' => 0.00,
            'cost' => 0.00,
            'status' => 'ongoing',
            'transaction_id' => null //TODO
        ]);

        return response()->json([
            'message' => 'Session Started',
            'data' => $newSession
        ], 201);
    }

    /**
     * Stop an ongoing charging session manually
     * 
     * @param StopChargingSessionRequest $request
     * @return JsonResponse
     */
    public function stop(StopChargingSessionRequest $request): JsonResponse
    {
        $data = $request->validated();

        $chargingSession = ChargingSession::where('id', $data['id'])
            ->where('member_id', $request->user()->id)
            ->where('status', 'ongoing')
            ->with(['charger', 'vehicle.model'])
            ->first();

        if (!$chargingSession) {
            return response()->json(['message' => 'Session not found or already completed'], 404);
        }

        // 🛡️ SAFETY CHECK 2: Do we have the necessary data to calculate?
        // (Prevents crashing if a car or charger was deleted from DB mid-session)
        if (!$chargingSession->charger || !$chargingSession->vehicle || !$chargingSession->vehicle->model) {
            return response()->json(['message' => 'System Error: Missing Charger or Vehicle data'], 500);
        }

        $output = $chargingSession->charger->power_output; // e.g., 11 (kW)
        $capacity = $chargingSession->vehicle->model->battery_capacity; // e.g., 60 (kWh)
        $startPercent = $chargingSession->start_battery_percent;
        $ratePerKwh = $chargingSession->charger->fee;



        $endTime = now();
        $durationMinutes = $chargingSession->start_time->diffInMinutes($endTime);
        $durationHours = $durationMinutes / 60; // Convert to hours

        // 4. THE FORMULA
        // Energy Delivered = Power x Time
        // Assume 90% efficiency
        $efficiency = 0.90;
        $energyDeliveredKwh = ($output * $durationHours) * $efficiency;

        if ($capacity > 0) {
            $emptySpacePercent = 100 - $startPercent;
            $maxEnergyPossible = ($emptySpacePercent / 100) * $capacity;

            // If calculated energy is MORE than the battery can hold, 
            // cap it at the max possible.
            if ($energyDeliveredKwh > $maxEnergyPossible) {
                $energyDeliveredKwh = $maxEnergyPossible;
            }

            // Recalculate percent gained based on the CAPPED energy
            $percentGained = ($energyDeliveredKwh / $capacity) * 100;
        } else {
            $percentGained = 0;
        }

        // 5. Final Percentage Logic
        $theoreticalEndPercent = $startPercent + $percentGained;

        if ($theoreticalEndPercent > 100) {
            $theoreticalEndPercent = 100;
        }

        // 6. Cost Calculation
        $cost = $energyDeliveredKwh * $ratePerKwh;

        $chargingSession->update([
            'end_time' => $endTime,
            'end_battery_percent' => round($theoreticalEndPercent),
            'energy_consumed' => round($energyDeliveredKwh, 4),
            'cost' => round($cost, 2),
            'status' => 'completed'
        ]);

        return response()->json([
            'message' => 'Session Completed',
            'data' => $chargingSession
        ], 200);
    }

    public function dashboard()
    {
        $userId = auth()->id();

        $query = ChargingSession::where('member_id', $userId);

        if (!$query->exists()) {
            return response()->json(['message' => 'No session data', 'data' => []], 200);
        }

        $aggregates = $query->selectRaw('
        SUM(energy_consumed) as total_energy, 
        SUM(cost) as total_cost,
        SUM(EXTRACT(EPOCH FROM (end_time - start_time)) / 60) as total_duration_minutes
    ')->first();

        $emissionFactor = 0.58;
        $totalCo2 = $aggregates->total_energy * $emissionFactor;

        $dashboardData = [
            'total_energy_consumed' => (float) $aggregates->total_energy,
            'total_cost' => (float) $aggregates->total_cost,
            'total_charging_time' => round((float) $aggregates->total_duration_minutes, 2),
            'total_co2_saved' => (float) $totalCo2
        ];

        return response()->json([
            'message' => 'Successfully retrieved dashboard data',
            'data' => $dashboardData
        ], 200);
    }
    // =========================================================================
    // OCPP ROUTES - Remote Charging via OCPP Protocol
    // =========================================================================

    /**
     * Get user's active charging session (OCPP)
     * 
     * Returns the currently active charging session for the authenticated member,
     * including charger and station information.
     * 
     * 
     * @param Request $request The HTTP request containing authenticated member
     * @return JsonResponse JSON response with session data or 404 if no active session
     */
    public function active(Request $request): JsonResponse
    {
        $member = $request->user();

        $session = ChargingSession::where('member_id', $member->id)
            ->where('status', 'active')
            ->with(['charger.station', 'vehicle.model.brand'])
            ->latest()
            ->first();

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'No active charging session found'
            ]);
        }
        $demo = app(\App\Services\LocalDemoCharging::class);
        if ($demo->simulated($session) && $demo->supports($session->charger)) $session = $demo->reading($session);

        return response()->json([
            'success' => true,
            'data' => $session
        ]);
    }

    /**
     * Get user's charging session history (OCPP)
     * 
     * Returns a paginated list of completed charging sessions for the authenticated member,
     * including charger and station information.
     * 
     * 
     * @param Request $request The HTTP request containing authenticated member
     * @return JsonResponse JSON response with paginated session history
     */
    public function history(Request $request): JsonResponse
    {
        $member = $request->user();

        $sessions = ChargingSession::where('member_id', $member->id)
            ->where('status', 'completed')
            ->with(['charger.station'])
            ->orderBy('start_time', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $sessions
        ]);
    }

    /**
     * Start charging session remotely via OCPP
     * 
     * Allows a user to start a charging session remotely from their mobile app.
     * Validates the charger is available and sends a RequestStartTransaction
     * command to the charge point via OCPP.
     * 
     * 
     * @param RemoteStartChargingRequest $request The HTTP request containing charger_id, vehicle_id, and initial_soc
     * @return JsonResponse JSON response with command status or error
     */
    public function start(RemoteStartChargingRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $member = $request->user();
        $charger = Charger::find($validated['charger_id']);

        app(\App\Services\ChargingProximity::class)->assertNearby($validated['driver_location'],
            $charger->station?->latitude, $charger->station?->longitude);

        $reservation = Reservation::getValidReservationForStart($charger->id, $member->id);
        abort_if(!$reservation && $charger->reservations()->unreleased()->exists(), 409,
            'This connector is reserved. Only its booking owner can start during the booking window.');

        if ($reservation) {
            if ($charger->status === 'occupied' || $charger->status === 'faulted') {
                return response()->json(['message' => 'Charger is currently busy or faulted.'], 400);
            }
        } else {
            if (!$charger->isAvailable()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Charger is not available (Reserved or In Use)',
                    'data' => ['current_status' => $charger->status]
                ], 400);
            }
        }

        if ($validated['payment_method'] === 'wallet') {
            $minBalance = 100.00;
            if (!$member->wallet || $member->wallet->balance < $minBalance) {
                return response()->json(['success' => false, 'message' => 'Insufficient wallet balance.'], 402);
            }
        }

        $demo = app(\App\Services\LocalDemoCharging::class);
        if ($demo->supports($charger)) {
            return response()->json(['success'=>true, 'message'=>'Local simulated charging started',
                'data'=>$demo->start($member, $charger, $validated)]);
        }
          abort_if(($validated['target_soc'] ?? 100) < 100, 422, 'Target-based stopping is currently available for the simulated demo chargers.');
        if ($reservation) {
            $reservation->status = 'ongoing';
            $reservation->save();
        }

        try {
            $idToken = (string) $member->id;
            $result = $this->commandService->sendRemoteStart($charger, $idToken, 1, $validated['vehicle_id'], $validated['initial_soc']);

            $session = null;
            $attempts = 0;
            $maxAttempts = 10;

            while (!$session && $attempts < $maxAttempts) {
                $session = ChargingSession::where('member_id', $member->id)
                    ->where('charger_id', $charger->id)
                    ->whereIn('status', ['active', 'pending', 'preparing'])
                    ->latest()
                    ->first();

                if (!$session) {
                    sleep(1);
                    $attempts++;
                }
            }
            if ($session) {
                $session->update([
                    'payment_method' => $validated['payment_method'],
                    'stripe_payment_intent_id' => $validated['payment_intent_id'] ?? null,
                    'payment_status' => 'pending'
                ]);
            }
            app(PushNotificationService::class)->sendChargingSessionUpdate(
                $member,
                'Charging session has started!'
            );
            $charger->update(['status' => 'occupied']);
            return response()->json([
                'success' => true,
                'message' => 'Remote start command sent successfully',
                'data' => $session ? $session : $result
            ]);
        } catch (\Exception $e) {
            if (isset($reservation)) {
                $reservation->status = 'upcoming';
                $reservation->save();
            }

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 503);
        }
    }

    /**
     * Stop charging session remotely via OCPP
     * 
     * Allows a user to stop their active charging session remotely from their mobile app.
     * Validates session ownership and sends a RequestStopTransaction command to the
     * charge point via OCPP.
     * 
     * 
     * @param RemoteStopChargingRequest $request The HTTP request containing session_id
     * @param int $sessionId The ID of the charging session to stop
     * @return JsonResponse JSON response with command status or error
     */
    public function stopRemote(RemoteStopChargingRequest $request, int $sessionId): JsonResponse
    {
        $validated = $request->validated();
        $member = $request->user();

        $session = ChargingSession::where('id', $validated['session_id'])
            ->where('member_id', $member->id)
            ->where('status', 'active')
            ->first();

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'Session not found or already completed'
            ], 404);
        }

        try {
            $demo = app(\App\Services\LocalDemoCharging::class);
            if ($demo->simulated($session) && $demo->supports($session->charger)) {
                return response()->json(['success'=>true, 'message'=>'Local simulated charging stopped', 'data'=>$demo->reading($session, true)]);
            }
            $result = $this->commandService->sendRemoteStop($session);

            return response()->json([
                'success' => true,
                'message' => 'Remote stop command sent successfully',
                'data' => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 503);
        }
    }

    public function finalize(Request $request): JsonResponse
    {
        $data = $request->validate([
            'session_id' => 'required|integer',
            'voucher_claim_id' => 'nullable|exists:voucher_claims,id'
        ]);
        $member = $request->user();

        return DB::transaction(function () use ($data, $member) {
            $session = ChargingSession::where('member_id', $member->id)
                ->lockForUpdate()
                ->findOrFail($data['session_id']);

            if ($session->payment_status === 'paid') {
                return response()->json(['message' => 'Session already paid'], 400);
            }
            if ($session->status !== 'completed' || $session->cost === null) {
                return response()->json(['message' => 'The session must finish before payment.'], 409);
            }
            if (!$session->canPay()) {
                return response()->json(['message' => 'Payment is unavailable for this session.'], 409);
            }

            $voucherClaimId = $data['voucher_claim_id'] ?? null;
            try {
                $result = $this->paymentService->processPayment(
                    memberId: $member->id,
                    grossAmount: $session->cost,
                    method: $session->payment_method ?? 'wallet',
                    cardId: null,
                    voucherClaimId: $voucherClaimId,
                    description: "EV Charging Session #{$session->id}",
                    relatedObject: $session,
                    existingHoldId: $session->stripe_payment_intent_id
                );
            } catch (\Exception $e) {
                return response()->json(['message' => $e->getMessage()], 500);
            }

            $session->update([
                'payment_status' => 'paid',
                'cost' => $result['gross_amount'],
                'net_cost' => $result['net_amount'],
                'discount_amount' => $result['total_discount'],
                'voucher_claim_id' => $voucherClaimId,
            ]);

            // Complete related reservation if exists
            $reservation = Reservation::getInProgressReservation($session->charger_id, $session->member_id);
            if ($reservation) {
                $reservation->status = 'completed';
                $reservation->save();
            }
            DB::afterCommit(fn () => rescue(fn () => app(PushNotificationService::class)->sendChargingSessionUpdate(
                $member,
                'Charging session completed!'
            )));
            return response()->json([
                'message' => 'Payment successful',
                'data' => $result
            ]);
        });
    }
}
