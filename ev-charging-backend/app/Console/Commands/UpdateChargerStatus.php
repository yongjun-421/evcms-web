<?php

namespace App\Console\Commands;

use App\Services\V1\PushNotificationService;
use Illuminate\Console\Command;
use App\Models\Reservation;
use App\Models\Charger;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class UpdateChargerStatus extends Command
{
    protected $signature = 'chargers:update-status';

    protected $description = 'Update charger status 15 minutes before reservation starts';

    public function handle()
    {
        $this->info('Checking for upcoming reservations...');

        // 1. Define the time window (15 minutes from now)
        $startTimeCheck = Carbon::now()->addMinutes(15);

        // 2. Find reservations that:
        //    A. Are starting within the next 15 minutes (or exactly 15 mins away)
        //    B. AND belong to a charger that isn't already updated (prevent double updates)
        $this->info($startTimeCheck);
        $reservations = Reservation::query()
            ->where('start_time', '<=', $startTimeCheck)
            ->where('start_time', '>', Carbon::now())
            ->where('status', 'upcoming')
            ->get();

        $count = 0;

        foreach ($reservations as $reservation) {
            $charger = Charger::find($reservation->charger_id);
            $notiTextBody = "please reach there and standby.";
            if ($charger && $charger->status !== Charger::STATUS_OFFLINE && $charger->status !== Charger::STATUS_OCCUPIED) {

                $charger->status = Charger::STATUS_RESERVED;
                $charger->save();

                $notiTextBody = "charger has been reserved. Please reach on time.";

                $this->info("Updated Charger ID: {$charger->id} for Reservation ID: {$reservation->id}");
                $count++;
            }

            $user = $reservation->member;
            $timeToStart = Carbon::parse($reservation->start_time)->diffForHumans(Carbon::now(), [
                'parts' => 1,
                'short' => true,
            ]);
            $this->info($user->id);
            app(PushNotificationService::class)->sendReservationReminder($user, 'Start in '.$timeToStart.' minutes, '.$notiTextBody);
        }

        $this->info("Process complete. Updated {$count} chargers.");
    }
}