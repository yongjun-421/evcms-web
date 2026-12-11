<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Reservation\UpdateReservationRequest;
use App\Http\Requests\Admin\Reservation\CancelReservationRequest;
use App\Http\Resources\Admin\ReservationResource;
use App\Services\Admin\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function __construct(protected ReservationService $reservationService) {}

    /**
     * Get reservation overview/statistics
     * GET /api/admin/reservations/overview
     */
    public function overview(Request $request): JsonResponse
    {
        try {
            $admin = $request->user();
            $overview = $this->reservationService->getOverview($admin);

            return response()->json([
                'message' => 'Reservation overview retrieved successfully',
                'data' => $overview
            ]);
        } catch (\Exception $e) {
            \Log::error('Reservation overview error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to load reservation overview',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get paginated list of reservations
     * GET /api/admin/reservations
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $admin = $request->user();
            
            $filters = [
                'status' => $request->input('status'),
                'station_id' => $request->input('station_id'),
                'member_id' => $request->input('member_id'),
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
                'search' => $request->input('search'),
                'sort_by' => $request->input('sort_by', 'start_time'),
                'sort_order' => $request->input('sort_order', 'desc'),
                'per_page' => $request->input('per_page', 15),
            ];

            $reservations = $this->reservationService->getReservations($admin, $filters);

            return response()->json([
                'message' => 'Reservations retrieved successfully',
                'data' => [
                    'data' => ReservationResource::collection($reservations->items()),
                    'current_page' => $reservations->currentPage(),
                    'last_page' => $reservations->lastPage(),
                    'per_page' => $reservations->perPage(),
                    'total' => $reservations->total(),
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error('Reservation list error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to load reservations',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get single reservation details
     * GET /api/admin/reservations/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $admin = $request->user();
        $reservation = $this->reservationService->getReservation($admin, $id);

        if (!$reservation) {
            return response()->json([
                'message' => 'Reservation not found or you do not have permission to view it'
            ], 404);
        }

        return response()->json([
            'message' => 'Reservation details retrieved successfully',
            'data' => $reservation
        ]);
    }

    /**
     * Update reservation
     * PUT /api/admin/reservations/{id}
     */
    public function update(UpdateReservationRequest $request, int $id): JsonResponse
    {
        $admin = $request->user();
        $data = $request->validated();

        $reservation = $this->reservationService->updateReservation($admin, $id, $data);

        if (!$reservation) {
            return response()->json([
                'message' => 'Reservation not found or you do not have permission to update it'
            ], 404);
        }

        return response()->json([
            'message' => 'Reservation updated successfully',
            'data' => $reservation
        ]);
    }

    /**
     * Cancel reservation
     * POST /api/admin/reservations/{id}/cancel
     */
    public function cancel(CancelReservationRequest $request, int $id): JsonResponse
    {
        $admin = $request->user();
        $reason = $request->validated()['cancellation_reason'];

        $reservation = $this->reservationService->cancelReservation($admin, $id, $reason);

        if (!$reservation) {
            return response()->json([
                'message' => 'Reservation not found, already cancelled/completed, or you do not have permission'
            ], 404);
        }

        return response()->json([
            'message' => 'Reservation cancelled successfully',
            'data' => $reservation
        ]);
    }

    /**
     * Delete reservation (hard delete)
     * DELETE /api/admin/reservations/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $admin = $request->user();
        
        $deleted = $this->reservationService->deleteReservation($admin, $id);

        if (!$deleted) {
            return response()->json([
                'message' => 'Reservation not found or you do not have permission to delete it'
            ], 404);
        }

        return response()->json([
            'message' => 'Reservation deleted successfully'
        ]);
    }

    /**
     * Get stations accessible by current admin (for filters)
     * GET /api/admin/reservations/stations
     */
    public function getStations(Request $request): JsonResponse
    {
        $admin = $request->user();
        $stations = $this->reservationService->getAccessibleStations($admin);

        return response()->json([
            'message' => 'Stations retrieved successfully',
            'data' => $stations
        ]);
    }
}
