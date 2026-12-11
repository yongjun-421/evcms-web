<?php

namespace App\Jobs;

use App\Models\Maintenance;
use App\Models\Charger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

/**
 * Job to process scheduled maintenance status transitions
 * 
 * This job runs periodically to:
 * 1. Transition scheduled maintenance to in-progress when start time arrives
 * 2. Mark maintenance as overdue if not started after scheduled time
 * 3. Transition in-progress maintenance to completed when end time arrives
 * 4. Sync charger operational status based on maintenance state
 * 
 * Requirements: 10.1, 10.2, 10.3, 10.4, 10.5, 10.6
 */
class ProcessScheduledMaintenanceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     * 
     * Main entry point that orchestrates all maintenance status transitions
     * and charger status synchronization.
     *
     * Requirements: 10.1, 10.2, 10.3, 10.4, 10.5
     *
     * @return void
     */
    public function handle(): void
    {
        Log::info('ProcessScheduledMaintenanceJob: Starting maintenance status processing');

        // Process overdue first to catch maintenance that completely missed its window
        $overdueProcessed = $this->processOverdueMaintenance();
        
        // Then process scheduled maintenance that should start now
        $scheduledProcessed = $this->processScheduledMaintenance();
        
        // Process in-progress maintenance that should be completed
        $completedProcessed = $this->processInProgressMaintenance();

        Log::info('ProcessScheduledMaintenanceJob: Processing complete', [
            'scheduled_to_in_progress' => $scheduledProcessed,
            'scheduled_to_overdue' => $overdueProcessed,
            'in_progress_to_completed' => $completedProcessed,
        ]);
    }

    /**
     * Process scheduled maintenance that should transition to in-progress
     * 
     * Finds all maintenance records with status "scheduled" where the start_date
     * (and optionally start_time) has arrived, transitions them to "in-progress",
     * and syncs the charger operational status.
     *
     * Requirements: 10.2, 10.3
     *
     * @return int Number of maintenance records transitioned
     */
    private function processScheduledMaintenance(): int
    {
        $now = Carbon::now();
        $count = 0;

        // Find scheduled maintenance where start time has arrived
        $maintenanceRecords = Maintenance::where('status', 'scheduled')
            ->where(function ($query) use ($now) {
                // If start_time is set, check both date and time
                $query->where(function ($q) use ($now) {
                    $q->whereNotNull('start_time')
                      ->where('start_time', '<=', $now);
                })
                // If start_time is not set, just check if start_date has arrived
                ->orWhere(function ($q) use ($now) {
                    $q->whereNull('start_time')
                      ->where('start_date', '<=', $now->format('Y-m-d'));
                });
            })
            ->get();

        foreach ($maintenanceRecords as $maintenance) {
            try {
                // Transition to in-progress
                $maintenance->update(['status' => 'in-progress']);
                
                // Sync charger status
                $this->syncChargerStatus($maintenance);
                
                $count++;
                
                Log::info('ProcessScheduledMaintenanceJob: Transitioned maintenance to in-progress', [
                    'maintenance_id' => $maintenance->id,
                    'charger_id' => $maintenance->charger_id,
                    'start_date' => $maintenance->start_date,
                    'start_time' => $maintenance->start_time,
                ]);
            } catch (\Exception $e) {
                Log::error('ProcessScheduledMaintenanceJob: Failed to transition maintenance', [
                    'maintenance_id' => $maintenance->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        return $count;
    }

    /**
     * Process scheduled maintenance that is overdue
     * 
     * Finds all maintenance records with status "scheduled" where the end_date
     * has passed without the maintenance being started, and marks them as "overdue".
     *
     * Requirements: 10.4, 10.5
     *
     * @return int Number of maintenance records marked as overdue
     */
    private function processOverdueMaintenance(): int
    {
        $now = Carbon::now();
        $count = 0;

        // Find scheduled maintenance where end date has passed
        $maintenanceRecords = Maintenance::where('status', 'scheduled')
            ->where(function ($query) use ($now) {
                // If end_time is set, check both date and time
                $query->where(function ($q) use ($now) {
                    $q->whereNotNull('end_time')
                      ->where('end_time', '<', $now);
                })
                // If end_time is not set, check if end_date has passed
                ->orWhere(function ($q) use ($now) {
                    $q->whereNull('end_time')
                      ->where('end_date', '<', $now->format('Y-m-d'));
                });
            })
            ->get();

        foreach ($maintenanceRecords as $maintenance) {
            try {
                // Mark as overdue
                $maintenance->update(['status' => 'overdue']);
                
                $count++;
                
                Log::info('ProcessScheduledMaintenanceJob: Marked maintenance as overdue', [
                    'maintenance_id' => $maintenance->id,
                    'charger_id' => $maintenance->charger_id,
                    'end_date' => $maintenance->end_date,
                    'end_time' => $maintenance->end_time,
                ]);
            } catch (\Exception $e) {
                Log::error('ProcessScheduledMaintenanceJob: Failed to mark maintenance as overdue', [
                    'maintenance_id' => $maintenance->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        return $count;
    }

    /**
     * Process in-progress maintenance that should be completed
     * 
     * Finds all maintenance records with status "in-progress" where the end_date
     * (and optionally end_time) has arrived, transitions them to "completed",
     * and syncs the charger operational status back to operational.
     *
     * Requirements: 10.2, 10.3, 10.6
     *
     * @return int Number of maintenance records completed
     */
    private function processInProgressMaintenance(): int
    {
        $now = Carbon::now();
        $count = 0;

        // Find in-progress maintenance where end time has arrived
        $maintenanceRecords = Maintenance::where('status', 'in-progress')
            ->where(function ($query) use ($now) {
                // If end_time is set, check both date and time
                $query->where(function ($q) use ($now) {
                    $q->whereNotNull('end_time')
                      ->where('end_time', '<=', $now);
                })
                // If end_time is not set, just check if end_date has arrived or passed
                ->orWhere(function ($q) use ($now) {
                    $q->whereNull('end_time')
                      ->where('end_date', '<=', $now->format('Y-m-d'));
                });
            })
            ->get();

        foreach ($maintenanceRecords as $maintenance) {
            try {
                // Transition to completed
                $maintenance->update(['status' => 'completed']);
                
                // Sync charger status back to operational
                $this->syncChargerStatus($maintenance);
                
                $count++;
                
                Log::info('ProcessScheduledMaintenanceJob: Transitioned maintenance to completed', [
                    'maintenance_id' => $maintenance->id,
                    'charger_id' => $maintenance->charger_id,
                    'end_date' => $maintenance->end_date,
                    'end_time' => $maintenance->end_time,
                ]);
            } catch (\Exception $e) {
                Log::error('ProcessScheduledMaintenanceJob: Failed to complete maintenance', [
                    'maintenance_id' => $maintenance->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        return $count;
    }

    /**
     * Sync charger operational status based on maintenance status
     * 
     * Updates the charger's operational_status field based on the maintenance
     * record's status:
     * - in-progress: Set charger to "Under Maintenance"
     * - completed: Set charger to "Operational"
     * - scheduled/overdue: No status change
     *
     * Requirements: 10.2, 10.6
     *
     * @param Maintenance $maintenance Maintenance record
     * @return void
     */
    private function syncChargerStatus(Maintenance $maintenance): void
    {
        $charger = $maintenance->charger;

        if (!$charger) {
            Log::warning('ProcessScheduledMaintenanceJob: Charger not found for maintenance', [
                'maintenance_id' => $maintenance->id,
                'charger_id' => $maintenance->charger_id,
            ]);
            return;
        }

        switch ($maintenance->status) {
            case 'in-progress':
                $charger->update(['operational_status' => Charger::OPERATIONAL_STATUS_UNDER_MAINTENANCE]);
                Log::info('ProcessScheduledMaintenanceJob: Charger status updated to Under Maintenance', [
                    'charger_id' => $charger->id,
                    'maintenance_id' => $maintenance->id,
                ]);
                break;

            case 'completed':
                $charger->update(['operational_status' => Charger::OPERATIONAL_STATUS_OPERATIONAL]);
                Log::info('ProcessScheduledMaintenanceJob: Charger status updated to Operational', [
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
}
