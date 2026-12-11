<?php
namespace App\Services;

use App\Models\{Charger, ChargingSession, Member, OcpiChargingSession, Reservation, Vehicle};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Only the explicitly seeded fictional local charge points use this simulator.
class LocalDemoCharging
{
    public function supports(Charger $charger): bool
    {
        return app()->environment(['local', 'testing']) && config('ocpi.enabled')
            && $charger->vendor === 'FYP Local Charging Network'
            && in_array($charger->charge_point_id, config('ocpi.local_demo_charge_points', []), true);
    }
    public function simulated(ChargingSession $session): bool
    {
        return str_starts_with((string) $session->transaction_id, 'FYP-LOCAL-DEMO-');
    }
    public function start(Member $member, Charger $charger, array $data): ChargingSession
    {
        abort_unless($this->supports($charger), 404);
        return DB::transaction(function () use ($member, $charger, $data) {
            Member::whereKey($member->id)->lockForUpdate()->firstOrFail();
            $charger = Charger::lockForUpdate()->findOrFail($charger->id);
            $vehicle = Vehicle::with('model')->where('member_id', $member->id)->findOrFail($data['vehicle_id']);
            abort_if(ChargingSession::where('member_id', $member->id)->whereIn('status', ['active', 'pending', 'preparing', 'ongoing'])->exists()
                || OcpiChargingSession::where('member_id', $member->id)->whereNotIn('status', ['completed', 'failed'])->exists(), 409, 'You already have an active charging session.');
            $booking = $charger->reservations()->unreleased()->lockForUpdate()->first();
            abort_unless($charger->status === 'available' || ($charger->status === 'reserved' && $booking), 409, 'This connector is not available.');
            abort_if($booking && !Reservation::getValidReservationForStart($charger->id, $member->id), 409, 'This connector is reserved for another driver or a later booking window.');
            $capacity = (float) ($vehicle->model?->battery_capacity ?? 60);
            $power = (float) $charger->power_output; $rate = (float) $charger->fee;
            $target = $data['target_soc'] ?? 100;
            abort_unless($target > $data['initial_soc'] && $target <= 100, 422, 'The target battery level must be above the current level and no more than 100%.');
            abort_unless($capacity > 0 && $power > 0 && is_numeric($charger->fee) && $rate >= 0, 409, 'Charging prices or vehicle capacity are unavailable.');
            $session = ChargingSession::create(['transaction_id'=>'FYP-LOCAL-DEMO-'.Str::uuid(),
                'member_id'=>$member->id, 'charger_id'=>$charger->id, 'vehicle_id'=>$vehicle->id,
                'id_token'=>json_encode(['capacity'=>$capacity, 'power'=>$power, 'rate'=>$rate, 'target'=>$target]),
                'start_time'=>now(), 'start_battery_percent'=>$data['initial_soc'], 'charging_percentage'=>$data['initial_soc'],
                'energy_consumed'=>0, 'cost'=>0, 'status'=>'active', 'payment_method'=>$data['payment_method'],
                'stripe_payment_intent_id'=>$data['payment_intent_id'] ?? null, 'payment_status'=>'pending']);
            $charger->update(['status'=>'occupied']);
            if ($booking) $booking->update(['status'=>'ongoing']);
            return $session;
        });
    }
    public function reading(ChargingSession $session, bool $stop = false): ChargingSession
    {
        abort_unless($this->simulated($session) && $this->supports($session->charger), 404);
        return DB::transaction(function () use ($session, $stop) {
            $session = ChargingSession::lockForUpdate()->findOrFail($session->id);
            if ($session->status !== 'active') return $session;
            $snapshot = json_decode($session->id_token, true, flags: JSON_THROW_ON_ERROR);
            $seconds = max(0, $session->start_time->diffInSeconds(now(), false));
            $target = $snapshot['target'] ?? 100;
            $limit = $snapshot['capacity'] * ($target - $session->start_battery_percent) / 100;
            $targetSeconds = $limit / $snapshot['power'] * 3600;
            $reached = $seconds >= $targetSeconds;
            $energy = min($limit,
                $snapshot['power'] * $seconds / 3600);
            $values = ['energy_consumed'=>round($energy, 2), 'cost'=>round($energy * $snapshot['rate'], 2),
                'charging_percentage'=>min($target, round($session->start_battery_percent + $energy / $snapshot['capacity'] * 100, 2))];
            if ($stop || $reached) {
                $values += ['status'=>'completed', 'end_time'=>$reached ? $session->start_time->copy()->addSeconds((int) ceil($targetSeconds)) : now(), 'end_battery_percent'=>(int) round($values['charging_percentage'])];
                $charger = Charger::lockForUpdate()->findOrFail($session->charger_id);
                $charger->update(['status'=>'available']);
                Reservation::where('charger_id', $charger->id)->where('member_id', $session->member_id)
                    ->where('status', 'ongoing')->update(['status'=>'completed']);
            }
            $session->update($values);
            return $session->fresh(['charger.station', 'vehicle.model.brand']);
        });
    }
}
