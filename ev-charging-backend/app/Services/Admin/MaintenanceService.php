<?php

namespace App\Services\Admin;

use App\Models\Maintenance;
use App\Models\MaintenanceAttachment;
use App\Models\Charger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

/**
 * Service for managing maintenance scheduling and logging
 * 
 * Handles business logic for maintenance operations including:
 * - Maintenance record creation with conflict checking
 * - Status updates with automatic charger status synchronization
 * - File attachment management
 * - Calendar view generation
 * - Scheduling conflict detection
 */
class MaintenanceService
{
    /**
     * Get paginated list of maintenance records with filters
     *
     * @param array $filters Filter parameters (charger_id, status, start_date, end_date, per_page)
     * @return LengthAwarePaginator Paginated maintenance records
     */
    public function getMaintenanceRecords(array $filters): LengthAwarePaginator
    {
        $query = Maintenance::with(['charger.station', 'attachments']);

        // Apply charger filter
        if (!empty($filters['charger_id'])) {
            $query->where('charger_id', $filters['charger_id']);
        }

        // Apply status filter
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Apply date range filter
        if (!empty($filters['start_date'])) {
            $query->where('start_date', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->where('end_date', '<=', $filters['end_date']);
        }

        // Apply station filter
        if (!empty($filters['station_id'])) {
            $query->whereHas('charger', function ($q) use ($filters) {
                $q->where('station_id', $filters['station_id']);
            });
        }

        // Apply repair type filter
        if (!empty($filters['repair_type'])) {
            $query->where('repair_type', $filters['repair_type']);
        }

        // Sort by start date descending by default
        $query->orderBy('start_date', 'desc');

        $perPage = $filters['per_page'] ?? 15;
        
        return $query->paginate($perPage);
    }

    /**
     * Get single maintenance record with relationships
     *
     * @param int $id Maintenance ID
     * @return Maintenance Maintenance model with relationships loaded
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function getMaintenanceRecord(int $id): Maintenance
    {
        return Maintenance::with(['charger.station', 'attachments'])->findOrFail($id);
    }

    /**
     * Create new maintenance record with conflict checking
     *
     * @param array $data Maintenance data
     * @return Maintenance Created maintenance record
     * @throws \Exception If scheduling conflict exists
     */
    public function createMaintenance(array $data): Maintenance
    {
        return DB::transaction(function () use ($data) {
            // Check for scheduling conflicts
            if ($this->hasSchedulingConflict($data['charger_id'], $data['start_date'], $data['end_date'])) {
                throw new \Exception('Scheduling conflict: Another maintenance is already scheduled for this charger during the specified period.');
            }

            // Create maintenance record
            $maintenance = Maintenance::create([
                'charger_id' => $data['charger_id'],
                'performed_by' => $data['performed_by'],
                'repair_type' => $data['repair_type'],
                'description' => $data['description'],
                'cost' => $data['cost'],
                'status' => $data['status'] ?? 'scheduled',
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'start_time' => $data['start_time'] ?? null,
                'end_time' => $data['end_time'] ?? null,
            ]);

            // Handle file attachments if provided
            if (!empty($data['attachments'])) {
                $this->handleAttachmentUploads($maintenance, $data['attachments']);
            }

            // Sync charger operational status based on maintenance status
            $this->syncChargerStatus($maintenance);

            // Load relationships
            $maintenance->load(['charger.station', 'attachments']);

            return $maintenance;
        });
    }

    /**
     * Update existing maintenance record with status sync
     *
     * @param int $id Maintenance ID
     * @param array $data Updated maintenance data
     * @return Maintenance Updated maintenance record
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws \Exception If scheduling conflict exists
     */
    public function updateMaintenance(int $id, array $data): Maintenance
    {
        return DB::transaction(function () use ($id, $data) {
            $maintenance = Maintenance::findOrFail($id);

            // Check for scheduling conflicts if dates changed
            if (isset($data['start_date']) || isset($data['end_date'])) {
                $startDate = $data['start_date'] ?? $maintenance->start_date;
                $endDate = $data['end_date'] ?? $maintenance->end_date;
                
                if ($this->hasSchedulingConflict($maintenance->charger_id, $startDate, $endDate, $id)) {
                    throw new \Exception('Scheduling conflict: Another maintenance is already scheduled for this charger during the specified period.');
                }
            }

            // Track if status changed
            $statusChanged = isset($data['status']) && $data['status'] !== $maintenance->status;

            // Update maintenance record
            $maintenance->update($data);

            // Handle new file attachments if provided
            if (!empty($data['attachments'])) {
                $this->handleAttachmentUploads($maintenance, $data['attachments']);
            }

            // Sync charger operational status if status changed
            if ($statusChanged) {
                $this->syncChargerStatus($maintenance);
            }

            // Reload relationships
            $maintenance->load(['charger.station', 'attachments']);

            return $maintenance;
        });
    }

    /**
     * Delete maintenance record with file cleanup
     *
     * @param int $id Maintenance ID
     * @return bool True if deletion successful
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function deleteMaintenance(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $maintenance = Maintenance::findOrFail($id);

            // Delete all attachment files
            foreach ($maintenance->attachments as $attachment) {
                if ($attachment->file_url) {
                    Storage::disk('public')->delete($attachment->file_url);
                }
            }

            // Delete attachment records (cascade will handle this, but explicit is clearer)
            $maintenance->attachments()->delete();

            // If maintenance was in-progress, restore charger to operational
            if ($maintenance->status === 'in-progress') {
                $charger = $maintenance->charger;
                $charger->update(['operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL]);
            }

            // Delete maintenance record
            return $maintenance->delete();
        });
    }

    /**
     * Check if there's a scheduling conflict for a charger
     *
     * @param int $chargerId Charger ID
     * @param string $startDate Start date
     * @param string $endDate End date
     * @param int|null $excludeMaintenanceId Maintenance ID to exclude from check (for updates)
     * @return bool True if conflict exists
     */
    public function hasSchedulingConflict(int $chargerId, string $startDate, string $endDate, ?int $excludeMaintenanceId = null): bool
    {
        $query = Maintenance::where('charger_id', $chargerId)
            ->where('status', '!=', 'completed')
            ->where(function ($q) use ($startDate, $endDate) {
                // Check for overlapping date ranges
                $q->whereBetween('start_date', [$startDate, $endDate])
                  ->orWhereBetween('end_date', [$startDate, $endDate])
                  ->orWhere(function ($q2) use ($startDate, $endDate) {
                      $q2->where('start_date', '<=', $startDate)
                         ->where('end_date', '>=', $endDate);
                  });
            });

        // Exclude current maintenance when updating
        if ($excludeMaintenanceId) {
            $query->where('id', '!=', $excludeMaintenanceId);
        }

        return $query->exists();
    }

    /**
     * Get maintenance records for calendar view
     *
     * @param array $filters Filter parameters (start_date, end_date, station_id, charger_id)
     * @return \Illuminate\Database\Eloquent\Collection Maintenance records formatted for calendar
     */
    public function getMaintenanceCalendar(array $filters)
    {
        $query = Maintenance::with(['charger.station']);

        // Apply date range filter (required for calendar)
        if (!empty($filters['start_date'])) {
            $query->where('start_date', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->where('end_date', '<=', $filters['end_date']);
        }

        // Apply station filter
        if (!empty($filters['station_id'])) {
            $query->whereHas('charger', function ($q) use ($filters) {
                $q->where('station_id', $filters['station_id']);
            });
        }

        // Apply charger filter
        if (!empty($filters['charger_id'])) {
            $query->where('charger_id', $filters['charger_id']);
        }

        // Apply status filter
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderBy('start_date', 'asc')->get();
    }

    /**
     * Sync charger operational status based on maintenance status
     *
     * @param Maintenance $maintenance Maintenance record
     * @return void
     */
    private function syncChargerStatus(Maintenance $maintenance): void
    {
        $charger = $maintenance->charger;

        switch ($maintenance->status) {
            case 'in-progress':
                $charger->update(['operational_status' => Charger::OPERATIONAL_STATUS_UNDER_MAINTENANCE]);
                Log::info('Charger status updated to Under Maintenance', [
                    'charger_id' => $charger->id,
                    'maintenance_id' => $maintenance->id,
                ]);
                break;

            case 'completed':
                $charger->update(['operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL]);
                Log::info('Charger status updated to Operational', [
                    'charger_id' => $charger->id,
                    'maintenance_id' => $maintenance->id,
                ]);
                break;

            case 'scheduled':
            case 'overdue':
                // No status change for scheduled or overdue maintenance
                break;
        }
    }

    /**
     * Get reservations that conflict with a maintenance period
     * 
     * This method finds all active reservations (upcoming or in-progress) 
     * that overlap with the specified maintenance period for a charger.
     * 
     * Use cases:
     * - Before scheduling maintenance, check if any reservations will be affected
     * - When creating maintenance, notify affected users
     * - Display warnings to admins about reservation conflicts
     * 
     * @param int $chargerId Charger ID
     * @param string $startDate Maintenance start date (Y-m-d format)
     * @param string $endDate Maintenance end date (Y-m-d format)
     * @return \Illuminate\Database\Eloquent\Collection Collection of conflicting reservations
     */
    public function getConflictingReservations(int $chargerId, string $startDate, string $endDate)
    {
        return \App\Models\Reservation::where('charger_id', $chargerId)
            ->whereIn('status', ['upcoming', 'ongoing'])
            ->where('date', '>=', $startDate)
            ->where('date', '<=', $endDate)
            ->with(['member', 'charger.station'])
            ->orderBy('date', 'asc')
            ->orderBy('start_time', 'asc')
            ->get();
    }

    /**
     * Handle file attachment uploads
     *
     * @param Maintenance $maintenance Maintenance record
     * @param array $attachments Array of uploaded files
     * @return void
     */
    private function handleAttachmentUploads(Maintenance $maintenance, array $attachments): void
    {
        foreach ($attachments as $file) {
            if ($file instanceof \Illuminate\Http\UploadedFile) {
                $path = $file->store('maintenance-attachments', 'public');
                
                MaintenanceAttachment::create([
                    'maintenance_id' => $maintenance->id,
                    'file_name' => $file->getClientOriginalName(),
                    'file_type' => $file->getClientMimeType(),
                    'file_url' => $path,
                ]);
            }
        }
    }
}
