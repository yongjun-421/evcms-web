<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Models\NotificationProgress;
use App\Models\Member;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Coordinator job that chunks members and dispatches batch jobs
 * 
 * This job is responsible for:
 * - Creating the NotificationProgress record
 * - Counting total eligible members
 * - Chunking members into batches of 500 (FCM multicast limit)
 * - Dispatching SendNotificationBatchJob for each chunk
 * 
 * Requirements: 1.1, 1.2, 2.1, 4.2, 7.1
 */
class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The notification ID to send
     *
     * @var int
     */
    public int $notificationId;

    /**
     * The number of times the job may be attempted
     *
     * @var int
     */
    public $tries = 1;

    /**
     * The number of seconds the job can run before timing out
     *
     * @var int
     */
    public $timeout = 300;

    /**
     * Create a new job instance
     *
     * @param int $notificationId
     * @return void
     */
    public function __construct(int $notificationId)
    {
        $this->notificationId = $notificationId;
    }

    /**
     * Execute the job
     *
     * @return void
     */
    public function handle(): void
    {
        // Load notification with roles
        $notification = Notification::with('roles')->find($this->notificationId);

        if (!$notification) {
            Log::error('SendNotificationJob: Notification not found', [
                'notification_id' => $this->notificationId,
            ]);
            return;
        }

        // Check if cancelled and exit if so
        if ($notification->status === Notification::STATUS_CANCELLED) {
            Log::info('SendNotificationJob: Notification cancelled, exiting', [
                'notification_id' => $this->notificationId,
            ]);
            return;
        }

        // Create NotificationProgress record with started_at
        $progress = NotificationProgress::create([
            'notification_id' => $this->notificationId,
            'total_recipients' => 0, // Will be updated after counting
            'sent_count' => 0,
            'failed_count' => 0,
            'started_at' => now(),
        ]);

        // Build member query based on roles (reuse existing logic)
        $memberQuery = $this->buildMemberQuery($notification);

        // Count total eligible members (those who will actually receive notifications)
        // We need to count only members with notification settings and device tokens
        $totalMembers = $memberQuery->whereHas('notificationSettings', function($q) {
            $q->whereNotNull('device_token');
        })->count();
        
        $progress->update(['total_recipients' => $totalMembers]);

        // Log send operation start
        Log::info('SendNotificationJob: Starting notification send', [
            'notification_id' => $this->notificationId,
            'role_count' => $notification->roles->count(),
            'estimated_recipients' => $totalMembers,
        ]);

        // If no members, mark as complete and return
        if ($totalMembers === 0) {
            $notification->update(['status' => Notification::STATUS_SENT]);
            $progress->update(['completed_at' => now()]);
            
            Log::info('SendNotificationJob: No eligible members found', [
                'notification_id' => $this->notificationId,
            ]);
            return;
        }

        // Chunk query by 500 members (FCM multicast limit)
        $batchNumber = 1;
        $memberQuery->chunk(500, function ($members) use (&$batchNumber) {
            // Extract member IDs
            $memberIds = $members->pluck('id')->toArray();

            // Dispatch SendNotificationBatchJob with member IDs and batch number
            SendNotificationBatchJob::dispatch(
                $this->notificationId,
                $memberIds,
                $batchNumber
            );

            $batchNumber++;
        });

        // Log coordinator completion
        Log::info('SendNotificationJob: Coordinator completed, batch jobs dispatched', [
            'notification_id' => $this->notificationId,
            'total_batches' => $batchNumber - 1,
            'total_members' => $totalMembers,
        ]);
    }

    /**
     * Build member query based on notification roles
     * Reuses the logic from NotificationService
     *
     * @param Notification $notification
     * @return \Illuminate\Database\Eloquent\Builder
     */
    private function buildMemberQuery(Notification $notification): \Illuminate\Database\Eloquent\Builder
    {
        $roles = $notification->roles;

        Log::debug('SendNotificationJob: Building member query', [
            'notification_id' => $this->notificationId,
            'roles' => $roles->pluck('role_name')->toArray(),
        ]);

        // Start with empty query
        $query = Member::query();
        $hasConditions = false;

        foreach ($roles as $role) {
            $roleName = $role->role_name;

            Log::debug('SendNotificationJob: Processing role', [
                'notification_id' => $this->notificationId,
                'role_name' => $roleName,
            ]);

            // Handle "All Users" role - return all members
            if (strtolower($roleName) === 'all users') {
                Log::debug('SendNotificationJob: Matched "All Users" role');
                return Member::with('notificationSettings');
            }

            // Add conditions for plan or tier
            if (!$hasConditions) {
                // First condition - use where
                $query->where(function ($q) use ($roleName) {
                    $this->addRoleConditions($q, $roleName);
                });
                $hasConditions = true;
            } else {
                // Subsequent conditions - use orWhere
                $query->orWhere(function ($q) use ($roleName) {
                    $this->addRoleConditions($q, $roleName);
                });
            }
        }

        // If no conditions were added, return empty query
        if (!$hasConditions) {
            Log::warning('SendNotificationJob: No conditions added, returning empty query');
            $query->whereRaw('1 = 0'); // Always false condition
        }

        $finalQuery = $query->with('notificationSettings');
        
        Log::debug('SendNotificationJob: Final query SQL', [
            'notification_id' => $this->notificationId,
            'sql' => $finalQuery->toSql(),
            'bindings' => $finalQuery->getBindings(),
        ]);

        return $finalQuery;
    }

    /**
     * Add role conditions to query (plan, tier name, or tier ID)
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $roleName
     * @return void
     */
    private function addRoleConditions($query, string $roleName): void
    {
        // Handle "member" role - match all members (no additional conditions needed)
        if (strtolower($roleName) === 'member') {
            // No conditions needed - all members match
            // Just add a dummy condition that's always true
            $query->whereRaw('1 = 1');
            return;
        }

        // Check if role_name is in "tier:{id}" format
        if (str_starts_with($roleName, 'tier:')) {
            $tierId = (int) substr($roleName, 5); // Extract ID after "tier:"
            
            // Match by tier ID
            $query->whereHas('tierRecords', function ($q) use ($tierId) {
                $q->whereNull('end_date')
                  ->where('membership_tier_id', $tierId);
            });
            return;
        }

        // Try to match by plan name
        $query->whereHas('planRecords', function ($q) use ($roleName) {
            $q->whereDate('start_date', '<=', now())
              ->whereDate('end_date', '>=', now())
              ->where('plan_name', $roleName);
        });

        // Also try to match by tier name
        $query->orWhereHas('tierRecords', function ($q) use ($roleName) {
            $q->whereNull('end_date')
              ->where('tier_name', $roleName);
        });
    }
}

