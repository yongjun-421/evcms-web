<?php

namespace App\Console\Commands;

use App\Models\Charger;
use Illuminate\Console\Command;
use App\Models\Reservation;
use App\Models\ChargingSession;
use Carbon\Carbon;
use App\Services\V1\PushNotificationService;

class CheckNoShows extends Command
{
    protected $signature = 'reservations:check-noshow';
    protected $description = 'Mark expired reservations as No Show and penalize user';

    public function handle()
    {
        $now = Carbon::now();
        $todayDate = $now->toDateString();

        $cutoffTime = $now->copy()->subMinutes(15)->format('H:i:s');

        $missedReservations = Reservation::query()
            ->where('status', 'upcoming')
            ->where(function ($query) use ($todayDate, $cutoffTime) {
                $query->where('date', '<', $todayDate)
                    ->orWhere(function ($subQuery) use ($todayDate, $cutoffTime) {
                        $subQuery->where('date', '=', $todayDate)
                            ->where('start_time', '<', $cutoffTime);
                    });
            })
            ->with(['member', 'charger'])
            ->get();
            
        foreach ($missedReservations as $reservation) {
            $user = $reservation->member;
            $charger = $reservation->charger;

            $dateOnly = Carbon::parse($reservation->date)->format('Y-m-d');
            $reservationStart = Carbon::parse($dateOnly . ' ' . $reservation->start_time);
            $this->info($reservationStart);
            $activeSession = ChargingSession::where('member_id', $user->id)
                ->where('charger_id', $charger->id)
                ->where(function ($q) use ($reservationStart) {
                    $q->where('created_at', '>=', $reservationStart->copy()->subMinutes(30))
                        ->where('created_at', '<=', Carbon::now());
                })
                ->first();

            if ($activeSession) {
                $reservation->update(['status' => 'ongoing']);
                $this->info("Reservation ID {$reservation->id} marked as ongoing (Active Session found).");
                continue;
            }

            $reservation->update([
                'status' => 'cancelled',
                'cancellation_reason' => 'No show by member'
            ]);

            if ($charger->status === Charger::STATUS_RESERVED) {
                $charger->update(['status' => Charger::STATUS_AVAILABLE]);
            }

            if ($user) {
                $notiTextBody = "Reservation at " . $reservation->start_time . " cancelled due to charger being occupied.";

                if ($charger->status !== Charger::STATUS_OCCUPIED) {
                    $user->banned_until = now()->addDay();
                    $notiTextBody = "Reservation at " . $reservation->start_time . " cancelled due to no-show. A 24h penalty has been applied.";
                }

                $user->save();

                try {
                    app(PushNotificationService::class)->sendReservationReminder($user, $notiTextBody);
                } catch (\Exception $e) {
                    $this->error("Failed to send notification: " . $e->getMessage());
                }
            }
        }

        $this->info('No-show check complete.');
    }
}