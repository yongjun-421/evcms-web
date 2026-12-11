<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Services\Admin\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessScheduledNotificationsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notifications:process-scheduled';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process scheduled notifications that are due to be sent';

    /**
     * The notification service instance.
     *
     * @var NotificationService
     */
    private NotificationService $notificationService;

    /**
     * Create a new command instance.
     *
     * @param NotificationService $notificationService
     * @return void
     */
    public function __construct(NotificationService $notificationService)
    {
        parent::__construct();
        $this->notificationService = $notificationService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $this->info('Processing scheduled notifications...');

        // Query notifications with status "Scheduled" and scheduled_at <= now()
        $scheduledNotifications = Notification::scheduled()
            ->scheduledBefore(now())
            ->get();

        $count = 0;

        // For each notification, call NotificationService.sendNotification()
        foreach ($scheduledNotifications as $notification) {
            try {
                // Call sendNotification to trigger the notification
                $this->notificationService->sendNotification($notification->id);

                // Log each scheduled notification triggered
                Log::info('Scheduled notification triggered', [
                    'notification_id' => $notification->id,
                    'scheduled_at' => $notification->scheduled_at,
                    'triggered_at' => now(),
                ]);

                $this->info("Triggered notification ID: {$notification->id}");
                $count++;
            } catch (\Exception $e) {
                // Log error but continue processing other notifications
                Log::error('Failed to trigger scheduled notification', [
                    'notification_id' => $notification->id,
                    'error' => $e->getMessage(),
                ]);

                $this->error("Failed to trigger notification ID: {$notification->id} - {$e->getMessage()}");
            }
        }

        $this->info("Process complete. Triggered {$count} scheduled notifications.");

        return Command::SUCCESS;
    }
}
