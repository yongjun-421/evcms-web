<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Reservation;
use App\Models\Member;
use App\Models\Station;
use App\Models\Charger;
use Carbon\Carbon;

class ReservationSeeder extends Seeder
{
    public function run(): void
    {
        $members = Member::all();
        $stations = Station::with('chargers')->get();

        if ($members->isEmpty() || $stations->isEmpty()) {
            $this->command->warn('Please seed Members and Stations first!');
            return;
        }

        $statuses = ['upcoming', 'ongoing', 'completed', 'cancelled'];
        
        // Create 50 sample reservations
        for ($i = 0; $i < 50; $i++) {
            $station = $stations->random();
            $charger = $station->chargers->random();
            $member = $members->random();
            
            // Random date within last 30 days or next 30 days
            $daysOffset = rand(-30, 30);
            $reservationDate = Carbon::now()->addDays($daysOffset);
            $startHour = rand(8, 18);
            $startTime = sprintf('%02d:00', $startHour);
            $durationHours = [1, 2, 3][rand(0, 2)];
            $endTime = sprintf('%02d:00', $startHour + $durationHours);
            
            // Determine status based on date
            if ($daysOffset < -1) {
                $status = ['completed', 'cancelled'][rand(0, 1)];
            } elseif ($daysOffset < 0) {
                $status = 'ongoing';
            } else {
                $status = 'upcoming';
            }
            
            $reservation = Reservation::create([
                'member_id' => $member->id,
                'charger_id' => $charger->id,
                'date' => $reservationDate->format('Y-m-d'),
                'start_time' => $startTime,
                'end_time' => $endTime,
                'status' => $status,
            ]);
            
            // Add cancellation details for cancelled reservations
            if ($status === 'cancelled') {
                $reservation->update([
                    'cancellation_reason' => [
                        'Customer requested cancellation',
                        'Charger maintenance required',
                        'Station temporarily closed',
                        'Customer no-show',
                    ][rand(0, 3)],
                    'cancelled_at' => $reservationDate->subHours(rand(1, 24)),
                    'cancelled_by_admin_id' => rand(1, 3), // Assuming admin IDs 1-3 exist
                ]);
            }
        }

        $this->command->info('Created 50 sample reservations');
    }
}
