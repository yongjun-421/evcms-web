<?php
namespace App\Services\Ocpi;
use App\Models\{OcpiChargingSession, OcpiChargeRecord};
use Illuminate\Support\Facades\{DB, Validator};
use RuntimeException;

class ChargeRecords {
    private function check(bool $ok): void { if (!$ok) throw new RuntimeException('Invalid final charging record'); }
    private function canonical(mixed $v): string {
        $sort = function ($value) use (&$sort) {
            if (!is_array($value)) return $value;
            if (!array_is_list($value)) ksort($value);
            return array_map($sort, $value);
        };
        return json_encode($sort($v), JSON_THROW_ON_ERROR);
    }
    private function ready(OcpiChargeRecord $record): array {
        return ['status' => 'ready', 'message' => null, 'data' => [
            'record_id' => $record->external_id, 'is_simulated' => true, 'received_at' => $record->created_at->toIso8601String(),
            'demo_paid_at' => $record->demo_paid_at?->toIso8601String(),
            'payment' => $record->paymentSummary(), ...$record->breakdown]];
    }

    public function payDemoBill(OcpiChargingSession $session): array
    {
        app(ChargingFlow::class)->enabled();
        abort_unless($session->partner?->is_simulated, 404);
        abort_unless($session->status === 'completed', 409, 'Finish charging before paying the demo bill.');

        return DB::transaction(function () use ($session) {
            $record = OcpiChargeRecord::where('ocpi_charging_session_id', $session->id)->lockForUpdate()->first();
            abort_unless($record, 409, 'Wait for the verified final bill before paying.');
            // Existing demo confirmations remain historical; never debit them retroactively.
            if ($record->isPaid()) return $this->ready($record);
            abort_unless(($record->breakdown['currency'] ?? null) === 'MYR', 409, 'Only verified MYR bills can be paid from this wallet.');
            $ledger = app(\App\Services\Payments\WalletLedger::class);
            $wallet = $ledger->lock($session->member_id);
            $cents = $ledger::cents($record->breakdown['total'] ?? null);
            $payment = $ledger->post($wallet, -$cents, 'OCPI-'.\Illuminate\Support\Str::uuid(),
                'Charging at '.($session->snapshot['station'] ?? 'partner charger'), $record);
            $record->update(['payment_id' => $payment->id, 'paid_at' => now()]);
            return $this->ready($record->refresh());
        });
    }

    public function bill(OcpiChargingSession $s): array {
        app(ChargingFlow::class)->enabled();
        if ($r = OcpiChargeRecord::where('ocpi_charging_session_id', $s->id)->first()) return $this->ready($r);
        if ($s->status !== 'completed') return ['status' => 'pending', 'message' => 'The final bill is available after charging finishes.', 'data' => null];
        if (!$s->pricing_snapshot) return ['status' => 'unavailable', 'message' => 'This session started before demo billing was enabled. Start a new demo session to see a bill.', 'data' => null];
        try {
            $p = $s->partner;
            $this->check($p->is_simulated && $p->status === 'connected' && (bool) $p->outgoing_token);
            $e = collect($p->endpoints)->first(fn ($e) => $e['identifier'] === 'cdrs' && $e['role'] === 'SENDER');
            $this->check((bool) $e);
            $items = app(CatalogSync::class)->fetchPages($e['url'].'?date_from='.rawurlencode($s->created_at->copy()->subMinutes(5)->toIso8601String()).'&limit=100', $p);
            $matches = array_values(array_filter($items, fn ($d) => is_array($d) && (($d['authorization_reference'] ?? null) === $s->id || ($d['session_id'] ?? null) === $s->external_session_id)));
            $this->check(count($matches) <= 1);
            if (!$matches) return ['status' => 'pending', 'message' => 'Waiting for the demo provider’s final charging record. Refresh to check again.', 'data' => null];
            return $this->ready($this->accept($s, $matches[0]));
        } catch (\Throwable $e) {
            return ['status' => 'unavailable', 'message' => 'The final bill could not be verified. Refresh to try again. No payment has been taken.', 'data' => null];
        }
    }
    public function accept(OcpiChargingSession $s, array $d): OcpiChargeRecord {
        app(ChargingFlow::class)->enabled();
        $p = $s->partner; $snap = $s->pricing_snapshot; $b = app(DemoBilling::class);
        $this->check($p->is_simulated && $s->status === 'completed' && (bool) $snap && (bool) $s->payload);
        $this->check(!Validator::make($d, ['id' => 'required|string|max:39', 'cdr_location' => 'required|array',
            'tariffs' => 'required|array|size:1', 'charging_periods' => 'required|array|min:1|max:1000',
            'total_cost.excl_vat' => 'required|numeric|min:0', 'total_cost.incl_vat' => 'required|numeric|min:0',
            'total_energy' => 'required|numeric|min:0|max:10000', 'total_time' => 'required|numeric|min:0|max:168'])->fails());
        $this->check(($d['country_code'] ?? null) === $p->country_code && ($d['party_id'] ?? null) === $p->party_id
            && ($d['session_id'] ?? null) === $s->external_session_id && ($d['authorization_reference'] ?? null) === $s->id
            && ($d['auth_method'] ?? null) === 'COMMAND' && ($d['currency'] ?? null) === 'MYR'
            && empty($d['credit']) && empty($d['credit_reference_id']) && empty($d['invoice_reference_id'])
            && ($d['total_parking_time'] ?? 0) == 0);
        $this->check($this->canonical($d['cdr_token'] ?? null) === $this->canonical($s->payload['cdr_token']));
        $location = $d['cdr_location'];
        foreach (['id', 'address', 'city', 'country', 'coordinates'] as $key) $this->check($this->canonical($location[$key] ?? null) === $this->canonical($snap['location'][$key] ?? null));
        $this->check(($location['evse_uid'] ?? null) === $s->evse_uid && ($location['connector_id'] ?? null) === $s->connector_id
            && is_string($location['evse_id'] ?? null) && $location['evse_id'] !== '' && $location['evse_id'] === ($snap['evse']['evse_id'] ?? null));
        foreach (['standard', 'format', 'power_type'] as $key) $this->check(($location['connector_'.$key] ?? null) === ($snap['connector'][$key] ?? null));
        $start = $b->millis($d['start_date_time'] ?? null); $end = $b->millis($d['end_date_time'] ?? null);
        $this->check($start === $b->millis($s->payload['start_date_time']) && $end === $b->millis($s->payload['end_date_time'])
            && $b->millis($d['last_updated'] ?? null) >= $end && $b->millis($d['last_updated']) <= now()->addMinutes(5)->getTimestampMs());
        $this->check(is_numeric($d['total_energy']) && !is_string($d['total_energy']) && abs($d['total_energy'] - $s->payload['kwh']) < 0.0000001
            && !is_string($d['total_time']) && abs($d['total_time'] * 3600000 - ($end - $start)) <= 1
            && $b->millis($d['charging_periods'][0]['start_date_time'] ?? null) === $start);
        $tariff = $d['tariffs'][0]; $originals = $snap['tariffs'];
        $this->check(count($originals) === 1);
        $original = $originals[0]; unset($tariff['last_updated'], $original['last_updated']);
        $this->check($this->canonical($tariff) === $this->canonical($original));
        $bill = $b->calculate($tariff, $snap['location']['time_zone'], $d['charging_periods'], $d['end_date_time']);
        $energy = 0;
        foreach ($d['charging_periods'] as $period) foreach ($period['dimensions'] as $dim) if ($dim['type'] === 'ENERGY') $energy += (int) round($dim['volume'] * 1000000);
        $this->check($energy === (int) round($d['total_energy'] * 1000000));
        foreach (['excl_vat' => 'subtotal', 'incl_vat' => 'total'] as $source => $target) {
            $value = $d['total_cost'][$source];
            $this->check((is_int($value) || is_float($value)) && is_finite((float) $value) && abs($value - $bill[$target]) < 0.000001);
        }
        foreach (['FLAT' => 'total_fixed_cost', 'ENERGY' => 'total_energy_cost', 'TIME' => 'total_time_cost'] as $type => $field) if (isset($d[$field])) {
            foreach (['excl_vat' => 'subtotal', 'incl_vat' => 'total'] as $source => $target) {
                $value = $d[$field][$source] ?? null;
                $expected = array_sum(array_map(fn ($line) => $line['type'] === $type ? (int) round($line[$target] * 100) : 0, $bill['lines'])) / 100;
                $this->check((is_int($value) || is_float($value)) && is_finite((float) $value) && abs($value - $expected) < 0.000001);
            }
        }
        return DB::transaction(function () use ($s, $d, $bill) {
            OcpiChargingSession::whereKey($s->id)->lockForUpdate()->firstOrFail();
            $hash = hash('sha256', $this->canonical($d));
            if ($r = OcpiChargeRecord::where('ocpi_charging_session_id', $s->id)->first()) {
                $this->check($r->payload_hash === $hash); return $r;
            }
            return OcpiChargeRecord::create(['ocpi_charging_session_id' => $s->id, 'ocpi_partner_id' => $s->ocpi_partner_id,
                'external_id' => $d['id'], 'payload' => $d, 'breakdown' => $bill, 'payload_hash' => $hash]);
        });
    }
}
