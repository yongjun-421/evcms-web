<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Admin;
use App\Models\Station;
use App\Models\Charger;
use App\Models\Member;
use App\Models\Reservation;
use Illuminate\Support\Facades\Hash;

class WhiteLabelTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * This seeder creates white label admins with their own stations and reservations
     * to test the white label isolation feature.
     */
    public function run(): void
    {
        // Create or get white label admins
        $wlAdmin1 = Admin::firstOrCreate(
            ['email' => 'wl1@example.com'],
            [
                'full_name' => 'White Label Admin 1',
                'password' => Hash::make('password123'),
                'role' => 'wl_admin',
                'status' => 'active',
            ]
        );

        $wlAdmin2 = Admin::firstOrCreate(
            ['email' => 'wl2@example.com'],
            [
                'full_name' => 'White Label Admin 2',
                'password' => Hash::make('password123'),
                'role' => 'wl_admin',
                'status' => 'active',
            ]
        );

        // Create or get stations
        $station1 = Station::firstOrCreate(
            ['name' => 'WL1 Station Alpha', 'admin_id' => $wlAdmin1->id],
            [
                'operator' => 'WL Admin 1',
                'address' => '123 Alpha Street, Kuala Lumpur',
                'picture' => 'default.jpg',
                'latitude' => 3.1390,
                'longitude' => 101.6869,
                'operating_hours' => '24/7',
            ]
        );

        $station2 = Station::firstOrCreate(
            ['name' => 'WL1 Station Beta', 'admin_id' => $wlAdmin1->id],
            [
                'operator' => 'WL Admin 1',
                'address' => '456 Beta Avenue, Petaling Jaya',
                'picture' => 'default.jpg',
                'latitude' => 3.1073,
                'longitude' => 101.6067,
                'operating_hours' => '06:00-22:00',
            ]
        );

        $station3 = Station::firstOrCreate(
            ['name' => 'WL2 Station Gamma', 'admin_id' => $wlAdmin2->id],
            [
                'operator' => 'WL Admin 2',
                'address' => '789 Gamma Road, Shah Alam',
                'picture' => 'default.jpg',
                'latitude' => 3.0738,
                'longitude' => 101.5183,
                'operating_hours' => '24/7',
            ]
        );

        $station4 = Station::firstOrCreate(
            ['name' => 'WL2 Station Delta', 'admin_id' => $wlAdmin2->id],
            [
                'operator' => 'WL Admin 2',
                'address' => '321 Delta Boulevard, Subang Jaya',
                'picture' => 'default.jpg',
                'latitude' => 3.0436,
                'longitude' => 101.5874,
                'operating_hours' => '07:00-23:00',
            ]
        );

        // Create or get chargers for each station
        $chargers = [];
        
        // Station 1 chargers
        $chargers[] = Charger::firstOrCreate(
            ['station_id' => $station1->id, 'connector_type' => 'Type 2'],
            ['power_output' => 22.0, 'status' => 'Available', 'fee' => 15.00]
        );
        
        $chargers[] = Charger::firstOrCreate(
            ['station_id' => $station1->id, 'connector_type' => 'CCS'],
            ['power_output' => 50.0, 'status' => 'Available', 'fee' => 25.00]
        );

        // Station 2 chargers
        $chargers[] = Charger::firstOrCreate(
            ['station_id' => $station2->id, 'connector_type' => 'Type 2'],
            ['power_output' => 22.0, 'status' => 'Available', 'fee' => 15.00]
        );

        // Station 3 chargers
        $chargers[] = Charger::firstOrCreate(
            ['station_id' => $station3->id, 'connector_type' => 'CHAdeMO'],
            ['power_output' => 50.0, 'status' => 'Available', 'fee' => 25.00]
        );
        
        $chargers[] = Charger::firstOrCreate(
            ['station_id' => $station3->id, 'connector_type' => 'Type 2'],
            ['power_output' => 22.0, 'status' => 'Available', 'fee' => 15.00]
        );

        // Station 4 chargers
        $chargers[] = Charger::firstOrCreate(
            ['station_id' => $station4->id, 'connector_type' => 'CCS'],
            ['power_output' => 50.0, 'status' => 'Available', 'fee' => 25.00]
        );

        // Get or create test members
        $members = Member::limit(3)->get();
        if ($members->count() < 3) {
            // Create test members if they don't exist
            for ($i = $members->count(); $i < 3; $i++) {
                $members->push(Member::create([
                    'full_name' => 'Test Member ' . ($i + 1),
                    'email' => 'member' . ($i + 1) . '@example.com',
                    'password' => Hash::make('password123'),
                    'phone_no' => '+6012345678' . $i,
                    'status' => 'active',
                ]));
            }
        }

        // Create reservations for WL Admin 1's stations
        $this->createReservationsForStation($station1, $chargers[0], $members, 5);
        $this->createReservationsForStation($station1, $chargers[1], $members, 3);
        $this->createReservationsForStation($station2, $chargers[2], $members, 4);

        // Create reservations for WL Admin 2's stations
        $this->createReservationsForStation($station3, $chargers[3], $members, 5);
        $this->createReservationsForStation($station3, $chargers[4], $members, 3);
        $this->createReservationsForStation($station4, $chargers[5], $members, 4);

        $this->command->info('White Label Test Data Created Successfully!');
        $this->command->info('');
        $this->command->info('White Label Admin 1:');
        $this->command->info('  Email: wl1@example.com');
        $this->command->info('  Password: password123');
        $this->command->info('  Stations: WL1 Station Alpha, WL1 Station Beta');
        $this->command->info('  Reservations: 12 total');
        $this->command->info('');
        $this->command->info('White Label Admin 2:');
        $this->command->info('  Email: wl2@example.com');
        $this->command->info('  Password: password123');
        $this->command->info('  Stations: WL2 Station Gamma, WL2 Station Delta');
        $this->command->info('  Reservations: 12 total');
    }

    /**
     * Create reservations for a specific station and charger
     */
    private function createReservationsForStation($station, $charger, $members, $count)
    {
        $statuses = ['upcoming', 'ongoing', 'completed', 'cancelled'];
        
        for ($i = 0; $i < $count; $i++) {
            $member = $members->random();
            $status = $statuses[array_rand($statuses)];
            
            // Generate random date within next 30 days for upcoming, or past 30 days for completed
            if ($status === 'upcoming') {
                $daysOffset = rand(1, 30);
            } else {
                $daysOffset = -rand(1, 30);
            }
            
            $reservationDate = now()->addDays($daysOffset);
            $startHour = rand(8, 18);
            $durationHours = [1, 2, 3][array_rand([1, 2, 3])];
            $endHour = $startHour + $durationHours;

            Reservation::create([
                'member_id' => $member->id,
                'charger_id' => $charger->id,
                'date' => $reservationDate->format('Y-m-d'),
                'start_time' => sprintf('%02d:00', $startHour),
                'end_time' => sprintf('%02d:00', $endHour),
                'status' => $status,
                'cancellation_reason' => $status === 'cancelled' ? 'Cancelled by user request' : null,
                'cancelled_at' => $status === 'cancelled' ? now() : null,
            ]);
        }
    }
}
