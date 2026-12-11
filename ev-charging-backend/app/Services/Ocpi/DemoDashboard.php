<?php
namespace App\Services\Ocpi;
use App\Models\{Member, OcpiChargingSession};
use Carbon\CarbonImmutable;

class DemoDashboard {
    public function summary(Member $member): array {
        // Only saved, completed demo records. Never mix these with wallet/payment totals.
        $rows = OcpiChargingSession::query()->where('member_id', $member->id)->where('status', 'completed')
            ->whereHas('partner', fn ($q) => $q->where('is_simulated', true))
            ->leftJoin('ocpi_charge_records as cdr', 'cdr.ocpi_charging_session_id', '=', 'ocpi_charging_sessions.id')
            ->orderByDesc('ocpi_charging_sessions.created_at')->orderByDesc('ocpi_charging_sessions.id')
            ->get(['ocpi_charging_sessions.id', 'ocpi_charging_sessions.payload', 'ocpi_charging_sessions.pricing_snapshot', 'cdr.breakdown as bill']);
        $energy = 0; $milliseconds = 0; $cents = 0; $billed = 0; $pending = 0; $unavailable = 0; $pendingIds = [];
        foreach ($rows as $s) {
            $payload = $s->payload;
            $energy += (int) round($payload['kwh'] * 1000000);
            $milliseconds += max(0, CarbonImmutable::parse($payload['end_date_time'])->getTimestampMs() - CarbonImmutable::parse($payload['start_date_time'])->getTimestampMs());
            if ($s->bill !== null) {
                $bill = json_decode($s->bill, true, flags: JSON_THROW_ON_ERROR);
                $cents += (int) round($bill['total'] * 100); $billed++;
            } elseif ($s->pricing_snapshot) { $pending++; $pendingIds[] = $s->id; }
            else $unavailable++;
        }
        // Reuses the legacy app's coefficient only as a fictional demo assumption.
        $factor = 0.58;
        return ['is_simulated' => true, 'currency' => 'MYR', 'completed_sessions' => $rows->count(), 'billed_sessions' => $billed,
            'pending_bills' => $pending, 'unavailable_bills' => $unavailable,
            'pending_bill_session_id' => $pendingIds[0] ?? null, 'pending_bill_session_ids' => $pendingIds,
            'total_charging_seconds' => (int) floor($milliseconds / 1000), 'total_energy_kwh' => $energy / 1000000,
            'total_cost' => $rows->count() && !$billed ? null : $cents / 100,
            'estimated_co2_kg' => round($energy / 1000000 * $factor, 6), 'co2_factor_kg_per_kwh' => $factor];
    }
}
