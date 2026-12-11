<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Models\NotificationProgress;
use App\Models\Member;
use App\Services\V1\FCMService;
use App\Exceptions\FCMQuotaExceededException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Job to send notifications to a batch of members using FCM multicast
 * 
 * This job processes a chunk of up to 500 members and sends notifications via FCM multicast.
 * It handles progress tracking and error handling.
 * 
 * Requirements: 1.2, 1.5, 2.2, 2.4, 2.5, 3.1, 5.2, 7.2
 */
class SendNotificationBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The notification ID to send
     *
     * @var int
     */
    public int $notificationId;

    /**
     * Array of member IDs to send to
     *
     * @var array
     */
    public array $memberIds;

    /**
     * Batch number for logging
     *
     * @var int
     */
    public int $batchNumber;

    /**
     * The number of times the job may be attempted
     *
     * @var int
     */
    public $tries = 3;

    /**
     * The number of seconds to wait before retrying the job
     *
     * @var array
     */
    public $backoff = [10, 30, 60];

    /**
     * The number of seconds the job can run before timing out
     *
     * @var int
     */
    public $timeout = 120;

    /**
     * Create a new job instance
     *
     * @param int $notificationId
     * @param array $memberIds
     * @param int $batchNumber
     * @return void
     */
    public function __construct(int $notificationId, array $memberIds, int $batchNumber)
    {
        $this->notificationId = $notificationId;
        $this->memberIds = $memberIds;
        $this->batchNumber = $batchNumber;
    }

    /**
     * Execute the job
     *
     * @param FCMService $fcmService
     * @return void
     */
    public function handle(FCMService $fcmService): void
    {
        $startTime = microtime(true);

        // Load notification
        $notification = Notification::find($this->notificationId);

        if (!$notification) {
            Log::error('SendNotificationBatchJob: Notification not found', [
                'notification_id' => $this->notificationId,
                'batch_number' => $this->batchNumber,
            ]);
            return;
        }

        // Load members by IDs with notificationSettings
        $members = Member::with('notificationSettings')
            ->whereIn('id', $this->memberIds)
            ->get();

        // Filter members using shouldSendToMember
        $eligibleMembers = $members->filter(function ($member) use ($notification) {
            return $this->shouldSendToMember($member, $notification->type);
        });

        // Extract device tokens
        $deviceTokens = $eligibleMembers->map(function ($member) {
            return $member->notificationSettings->device_token ?? null;
        })->filter()->values()->toArray();

        // If no device tokens, update progress and return
        if (empty($deviceTokens)) {
            $this->updateProgress(0, count($this->memberIds));
            
            Log::info('SendNotificationBatchJob: No eligible device tokens in batch', [
                'notification_id' => $this->notificationId,
                'batch_number' => $this->batchNumber,
                'total_members' => count($this->memberIds),
            ]);
            return;
        }

        // Send to FCM using multicast (up to 500 tokens in single request)
        try {
            $fcmResults = $fcmService->sendMulticast($deviceTokens, $notification->data);

            // Update progress atomically
            $this->updateProgress($fcmResults['success'], $fcmResults['failure']);

            // Calculate processing duration
            $duration = round(microtime(true) - $startTime, 2);

            // Log batch completion
            Log::info('SendNotificationBatchJob: Batch processing completed', [
                'notification_id' => $this->notificationId,
                'batch_number' => $this->batchNumber,
                'member_count' => count($this->memberIds),
                'eligible_members' => $eligibleMembers->count(),
                'device_tokens' => count($deviceTokens),
                'success' => $fcmResults['success'],
                'failure' => $fcmResults['failure'],
                'duration_seconds' => $duration,
            ]);
        } catch (FCMQuotaExceededException $e) {
            // Release job back to queue with 60-second delay
            Log::warning('SendNotificationBatchJob: FCM quota exceeded, releasing job', [
                'notification_id' => $this->notificationId,
                'batch_number' => $this->batchNumber,
                'delay_seconds' => 60,
            ]);
            
            $this->release(60);
        }
    }

    /**
     * Update notification progress atomically
     *
     * @param int $sent Number of successfully sent notifications
     * @param int $failed Number of failed notifications
     * @return void
     */
    private function updateProgress(int $sent, int $failed): void
    {
        DB::transaction(function () use ($sent, $failed) {
            $progress = NotificationProgress::where('notification_id', $this->notificationId)
                ->lockForUpdate()
                ->first();

            if (!$progress) {
                Log::error('SendNotificationBatchJob: Progress record not found', [
                    'notification_id' => $this->notificationId,
                    'batch_number' => $this->batchNumber,
                ]);
                return;
            }

            // Update counts
            $progress->sent_count += $sent;
            $progress->failed_count += $failed;
            $progress->save();

            // Check if all batches are complete
            $totalProcessed = $progress->sent_count + $progress->failed_count;
            
            if ($totalProcessed >= $progress->total_recipients) {
                // Mark notification as complete
                $notification = Notification::find($this->notificationId);
                
                if ($notification) {
                    $notification->update(['status' => Notification::STATUS_SENT]);
                    $progress->completed_at = now();
                    $progress->save();

                    Log::info('SendNotificationBatchJob: All batches complete, notification marked as Sent', [
                        'notification_id' => $this->notificationId,
                        'total_recipients' => $progress->total_recipients,
                        'sent_count' => $progress->sent_count,
                        'failed_count' => $progress->failed_count,
                    ]);
                }
            }
        });
    }

    /**
     * Check if notification should be sent to member based on preferences
     *
     * @param Member $member Member model with notificationSettings loaded
     * @param string $notificationType Notification type (manual, promotional, automated, personal)
     * @return bool True if notification should be sent
     */
    private function shouldSendToMember(Member $member, string $notificationType): bool
    {
        // Load notification settings if not already loaded
        if (!$member->relationLoaded('notificationSettings')) {
            $member->load('notificationSettings');
        }

        $settings = $member->notificationSettings;

        // Check if member has notification settings
        if (!$settings) {
            return false;
        }

        // Check if member has device_token
        if (empty($settings->device_token)) {
            return false;
        }

        // If allow_all is true, send all notifications
        if ($settings->allow_all) {
            return true;
        }

        // Check specific category flags based on notification type
        switch ($notificationType) {
            case 'automated':
                // Automated notifications are charging-related
                return $settings->charging_updates ?? false;

            case 'personal':
                // Personal notifications are account-related
                return $settings->account_updates ?? false;

            case 'manual':
            case 'promotional':
                // Manual and promotional notifications require allow_all or account_updates
                return $settings->account_updates ?? false;

            default:
                // Unknown notification type - don't send
                return false;
        }
    }

    /**
     * Handle a job failure
     *
     * @param \Throwable $exception
     * @return void
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('SendNotificationBatchJob: Job failed after all retries', [
            'notification_id' => $this->notificationId,
            'batch_number' => $this->batchNumber,
            'member_count' => count($this->memberIds),
            'exception' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
        ]);

        // Update progress with all members in batch marked as failed
        try {
            DB::transaction(function () {
                $progress = NotificationProgress::where('notification_id', $this->notificationId)
                    ->lockForUpdate()
                    ->first();

                if ($progress) {
                    $progress->failed_count += count($this->memberIds);
                    $progress->save();

                    // Check if this was the last batch
                    $totalProcessed = $progress->sent_count + $progress->failed_count;
                    
                    if ($totalProcessed >= $progress->total_recipients) {
                        $notification = Notification::find($this->notificationId);
                        
                        if ($notification) {
                            $notification->update(['status' => Notification::STATUS_FAILED]);
                            $progress->completed_at = now();
                            $progress->save();
                        }
                    }
                }
            });
        } catch (\Exception $e) {
            Log::error('SendNotificationBatchJob: Failed to update progress in failed() method', [
                'notification_id' => $this->notificationId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
