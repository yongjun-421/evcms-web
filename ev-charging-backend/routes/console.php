<?php

use App\Jobs\SendScheduledNotificationsJob;
use App\Jobs\ProcessScheduledMaintenanceJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

//Run this to test schduler || php artisan schedule:work


// Run every 5 minute to catch missed slots
Schedule::command('reservations:check-noshow')->everyFiveMinutes()->withoutOverlapping();

Schedule::command('chargers:update-status')->everyFiveMinutes()->withoutOverlapping();

// Check for scheduled notifications every minute
Schedule::job(new SendScheduledNotificationsJob())->everyMinute()->withoutOverlapping();

// Process scheduled notifications every minute
Schedule::command('notifications:process-scheduled')->everyMinute()->withoutOverlapping();

// Process scheduled maintenance status transitions every 15 minutes
Schedule::job(new ProcessScheduledMaintenanceJob())->everyFifteenMinutes()->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
