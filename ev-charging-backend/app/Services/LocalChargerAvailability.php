<?php
namespace App\Services;

use App\Models\{Charger, Member, Reservation, Station};

class LocalChargerAvailability
{
    public function charger(Charger $charger): array
    {
        $booking = $charger->reservations()->unreleased()->first();
        $member = auth()->user();
        $mine = $booking && $member instanceof Member && $booking->member_id === $member->id;
        $eligible = $mine && Reservation::getValidReservationForStart($charger->id, $member->id) !== null;
        return [...$charger->toArray(),
            'availability' => $booking && in_array($charger->status, ['available', 'reserved']) ? 'reserved' : $charger->status,
            'can_start' => in_array($charger->status, ['available', 'reserved'])
                && ($booking ? $eligible : $charger->status === 'available'),
            'booking' => $booking ? ['mine' => (bool) $mine, 'date' => $booking->date->format('Y-m-d'),
                'start_time' => $booking->start_time, 'end_time' => $booking->end_time] : null,
        ];
    }

    public function station(Station $station): array
    {
        $station->loadMissing('chargers');
        return [...$station->toArray(), 'chargers' => $station->chargers->map(fn ($charger) => $this->charger($charger))->all()];
    }
}
