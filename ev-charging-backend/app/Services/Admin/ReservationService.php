<?php

namespace App\Services\Admin;

use App\Models\Reservation;
use App\Models\Admin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class ReservationService
{
    /**
     * Get reservation statistics/overview
     */
    public function getOverview(Admin $admin): array
    {
        $query = Reservation::query();

        // White labelling admin can only see their stations' reservations
        if ($admin->role === 'wl_admin') {
            $query->forAdmin($admin->id);
        }

        // Get base query for reuse
        $baseQuery = clone $query;

        return [
            'total_reservations' => $baseQuery->count(),
            'upcoming' => (clone $query)->where('status', 'upcoming')->count(),
            'ongoing' => (clone $query)->where('status', 'ongoing')->count(),
            'completed' => (clone $query)->where('status', 'completed')->count(),
            'cancelled' => (clone $query)->where('status', 'cancelled')->count(),
        ];
    }

    /**
     * Get paginated reservations list with filters
     */
    public function getReservations(Admin $admin, array $filters = [])
    {
        // Start with base query and select specific fields
        $query = Reservation::select([
            'reservations.id',
            'reservations.member_id',
            'reservations.charger_id',
            'reservations.date',
            'reservations.start_time',
            'reservations.end_time',
            'reservations.status',
            'reservations.cancelled_by_admin_id',
            'reservations.created_at'
        ])->with([
            'member:id,full_name,email',
            'charger:id,connector_type,power_output,station_id',
            'charger.station:id,name,address',
            'cancelledByAdmin:id,full_name'
        ]);

        // Apply admin scope
        if ($admin->role === 'wl_admin') {
            $query->forAdmin($admin->id);
        }

        // Apply filters
        if (!empty($filters['status'])) {
            $query->where('reservations.status', $filters['status']);
        }

        if (!empty($filters['station_id'])) {
            $query->whereHas('charger', function ($q) use ($filters) {
                $q->where('station_id', $filters['station_id']);
            });
        }

        if (!empty($filters['member_id'])) {
            $query->where('reservations.member_id', $filters['member_id']);
        }

        if (!empty($filters['start_date'])) {
            $query->where('reservations.date', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->where('reservations.date', '<=', $filters['end_date']);
        }

        // Search - optimized
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            
            // Search by reservation ID (numeric or formatted like R0001)
            if (preg_match('/^R?(\d+)$/i', $search, $matches)) {
                $query->where('reservations.id', $matches[1]);
            } else {
                // Use whereHas for search (simpler and works with eager loading)
                $query->where(function ($q) use ($search) {
                    $q->whereHas('member', function ($q) use ($search) {
                        $q->where('full_name', 'like', "%{$search}%")
                          ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('charger.station', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    });
                });
            }
        }

        // Sort - handle both direct fields and related fields
        $sortBy = $filters['sort_by'] ?? 'date';
        $sortOrder = $filters['sort_order'] ?? 'desc';
        
        // Handle sorting by related tables
        switch ($sortBy) {
            case 'member_name':
                $query->join('members as sort_members', 'reservations.member_id', '=', 'sort_members.id')
                      ->orderBy('sort_members.full_name', $sortOrder)
                      ->select('reservations.*');
                break;
            case 'station_name':
                $query->join('chargers as sort_chargers', 'reservations.charger_id', '=', 'sort_chargers.id')
                      ->join('stations as sort_stations', 'sort_chargers.station_id', '=', 'sort_stations.id')
                      ->orderBy('sort_stations.name', $sortOrder)
                      ->select('reservations.*');
                break;
            case 'charger_type':
                $query->join('chargers as sort_chargers', 'reservations.charger_id', '=', 'sort_chargers.id')
                      ->orderBy('sort_chargers.connector_type', $sortOrder)
                      ->select('reservations.*');
                break;
            default:
                // Sort by reservation table fields
                $query->orderBy('reservations.' . $sortBy, $sortOrder);
                break;
        }

        // Paginate
        $perPage = $filters['per_page'] ?? 15;
        return $query->paginate($perPage);
    }

    /**
     * Get single reservation details
     */
    public function getReservation(Admin $admin, int $reservationId): ?Reservation
    {
        $query = Reservation::with(['member', 'charger.station', 'charger', 'cancelledByAdmin'])
            ->where('id', $reservationId);

        // White labelling admin can only see their stations' reservations
        if ($admin->role === 'wl_admin') {
            $query->forAdmin($admin->id);
        }

        return $query->first();
    }

    /**
     * Update reservation
     */
    public function updateReservation(Admin $admin, int $reservationId, array $data): ?Reservation
    {
        $reservation = $this->getReservation($admin, $reservationId);

        if (!$reservation) {
            return null;
        }

        $reservation->update($data);
        return $reservation->fresh(['member', 'charger.station', 'charger']);
    }

    /**
     * Cancel reservation
     */
    public function cancelReservation(Admin $admin, int $reservationId, string $reason): ?Reservation
    {
        $reservation = $this->getReservation($admin, $reservationId);

        if (!$reservation) {
            return null;
        }

        // Can't cancel already completed or cancelled reservations
        if (in_array($reservation->status, ['completed', 'cancelled'])) {
            return null;
        }

        $reservation->update([
            'status' => 'cancelled',
            'cancellation_reason' => $reason,
            'cancelled_at' => now(),
            'cancelled_by_admin_id' => $admin->id,
        ]);

        return $reservation->fresh(['member', 'charger.station', 'charger', 'cancelledByAdmin']);
    }

    /**
     * Delete reservation (hard delete)
     */
    public function deleteReservation(Admin $admin, int $reservationId): bool
    {
        $reservation = $this->getReservation($admin, $reservationId);

        if (!$reservation) {
            return false;
        }

        // Delete the reservation
        return $reservation->delete();
    }

    /**
     * Get stations accessible by admin (for filters)
     */
    public function getAccessibleStations(Admin $admin)
    {
        if ($admin->role === 'wl_admin') {
            return $admin->stations;
        }

        // Root and super_admin can see all stations
        return \App\Models\Station::all();
    }
}
