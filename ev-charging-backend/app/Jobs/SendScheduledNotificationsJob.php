<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Services\Admin\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Job to send scheduled notifications
 * 
 * This job runs periodically to check for notifications that are scheduled
 * to be sent and triggers the sending process through NotificationService.
 * 
 * Requirements: 7.1, 7.2, 7.3
 */
class SendScheduledNotificationsJob implements ShouldQueue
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
     * Retrieves all notifications with status "Scheduled" where scheduled_at
     * is less than or equal to the current time, and sends them via
     * NotificationService.
     *
     * Requirements: 7.2, 7.3
     *
     * @param NotificationService $notificationService
     * @return void
     */
    public function handle(NotificationService $notificationService): void
    {
        // Get all scheduled notifications where scheduled_at <= now
        $notifications = Notification::scheduled()
            ->scheduledBefore(now())
            ->get();

        $totalNotifications = $notifications->count();
        $successfulNotifications = 0;
        $failedNotifications = 0;
        $totalRecipientSuccess = 0;
        $totalRecipientFailure = 0;

        Log::info('SendScheduledNotificationsJob: Starting batch processing', [
            'total_notifications' => $totalNotifications,
        ]);

        // Send each notification
        foreach ($notifications as $notification) {
            try {
                $result = $notificationService->sendNotification($notification->id);
                
                $successfulNotifications++;
                $totalRecipientSuccess += $result['success'];
                $totalRecipientFailure += $result['failure'];
                
                Log::info('SendScheduledNotificationsJob: Successfully sent notification', [
                    'notification_id' => $notification->id,
                    'recipient_success_count' => $result['success'],
                    'recipient_failure_count' => $result['failure'],
                ]);
            } catch (\Exception $e) {
                // Log the error but continue processing other notifications
                $failedNotifications++;
                
                Log::error('SendScheduledNotificationsJob: Failed to send notification', [
                    'notification_id' => $notification->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        // Log final summary
        Log::info('SendScheduledNotificationsJob: Batch processing complete', [
            'total_notifications' => $totalNotifications,
            'successful_notifications' => $successfulNotifications,
            'failed_notifications' => $failedNotifications,
            'total_recipient_success' => $totalRecipientSuccess,
            'total_recipient_failure' => $totalRecipientFailure,
        ]);
    }
}

