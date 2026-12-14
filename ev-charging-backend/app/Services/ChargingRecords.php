<?php
namespace App\Services;
use App\Models\{Member, ChargingSession, OcpiChargingSession};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\{DB, Validator};
use Illuminate\Pagination\Cursor;

// One app-facing read model. Source records and payment workflows remain authoritative.
class ChargingRecords {
    private function local(Member $m) { return ChargingSession::where('member_id', $m->id)->where('status', 'completed'); }
    private function network(Member $m) { return OcpiChargingSession::where('member_id', $m->id)->where('status', 'completed')->whereHas('partner'); }
    private function duration($start, $end): ?int {
        if (!$start || !$end) return null;
        $a = CarbonImmutable::parse($start)->getTimestampMs(); $b = CarbonImmutable::parse($end)->getTimestampMs();
        return $b >= $a ? (int) floor(($b - $a) / 1000) : null;
    }
    private function number($n): ?float { return is_numeric($n) && is_finite((float) $n) && $n >= 0 ? (float) $n : null; }
    public function localView(ChargingSession $s): array {
        $cost = $this->number($s->net_cost ?? $s->cost);
        $model = $s->vehicle?->model;
        return ['id' => 'local:'.$s->id, 'session_id' => (string) $s->id, 'source' => 'local', 'is_simulated' => app(LocalDemoCharging::class)->simulated($s),
            'can_pay' => $s->canPay(),
            'payment_status' => $s->payment_status === 'paid' ? 'paid' : 'unpaid',
            'station' => $s->charger?->station?->name ?? 'Station information unavailable', 'provider' => $s->charger?->station?->operator ?? 'Local charging network',
            'connector' => $s->charger?->connector_type ?? 'Connector information unavailable',
            'vehicle' => $model ? trim(($model->brand?->name ?? '').' '.$model->name) : null, 'license_plate' => $s->vehicle?->license_plate,
            'started_at' => $s->start_time?->toIso8601String(), 'ended_at' => $s->end_time?->toIso8601String(),
            'duration_seconds' => $this->duration($s->start_time, $s->end_time), 'kwh' => $this->number($s->energy_consumed),
            'bill' => ['status' => $cost !== null ? 'ready' : 'unavailable', 'currency' => $cost !== null ? 'MYR' : null, 'total' => $cost, 'record_id' => null]];
    }
    public function networkView(OcpiChargingSession $s): array {
        $record = $s->chargeRecord; $bill = $record?->breakdown;
        $cost = ($bill['currency'] ?? null) === 'MYR' ? $this->number($bill['total'] ?? null) : null;
        $simulated = (bool) $s->partner->is_simulated;
        return ['id' => 'ocpi:'.$s->id, 'session_id' => $s->id, 'source' => 'ocpi', 'is_simulated' => $simulated,
            'payment_status' => $simulated ? ($record?->isPaid() ? 'paid' : 'unpaid') : null,
            'station' => $s->snapshot['station'] ?? 'Station information unavailable', 'provider' => $s->snapshot['provider'] ?? $s->partner->name,
            'connector' => $s->snapshot['connector'] ?? 'Connector information unavailable',
            'vehicle' => $s->snapshot['vehicle'] ?? null, 'license_plate' => $s->snapshot['license_plate'] ?? null,
            'started_at' => $s->payload['start_date_time'] ?? null, 'ended_at' => $s->payload['end_date_time'] ?? null,
            'duration_seconds' => $this->duration($s->payload['start_date_time'] ?? null, $s->payload['end_date_time'] ?? null),
            'kwh' => $this->number($s->payload['kwh'] ?? null),
            'bill' => ['status' => $cost !== null ? 'ready' : ($record || !$s->pricing_snapshot ? 'unavailable' : 'pending'),
                'currency' => $cost !== null ? 'MYR' : null, 'total' => $cost, 'record_id' => $cost !== null ? $record->external_id : null]];
    }
    public function detail(Member $m, string $source, string $id): array {
        if ($source === 'local') return $this->localView($this->local($m)->with('charger.station', 'vehicle.model.brand')->findOrFail($id));
        return $this->networkView($this->network($m)->with('chargeRecord', 'partner')->findOrFail($id));
    }
    public function history(Member $m, ?string $encoded): array {
        $cursor = null;
        if ($encoded !== null) {
            $d = json_decode(base64_decode(strtr($encoded, '-_', '+/'), true) ?: '', true);
            abort_unless(is_array($d) && !Validator::make($d, [
                'record_key' => ['required', 'string', 'max:50', 'regex:/^(local:[0-9]+|ocpi:[a-f0-9-]{36})$/'],
                'sort_at' => 'required|string|max:40|date', '_pointsToNextItems' => 'required|boolean',
            ])->fails() && $d['_pointsToNextItems'] === true, 422, 'Invalid history cursor.');
            $cursor = new Cursor(['sort_at' => $d['sort_at'], 'record_key' => $d['record_key']], true);
        }
        $local = $this->local($m)->selectRaw("id::text as source_id, 'local' as source, 'local:' || id::text as record_key, created_at as sort_at");
        $network = $this->network($m)->selectRaw("id::text as source_id, 'ocpi' as source, 'ocpi:' || id::text as record_key, created_at as sort_at");
        $page = DB::query()->fromSub($local->unionAll($network), 'records')->orderByDesc('sort_at')->orderByDesc('record_key')
            ->cursorPaginate(20, ['*'], 'cursor', $cursor);
        $keys = $page->getCollection();
        $locals = $this->local($m)->with('charger.station', 'vehicle.model.brand')->whereIn('id', $keys->where('source', 'local')->pluck('source_id'))->get()->keyBy('id');
        $networks = $this->network($m)->with('chargeRecord', 'partner')->whereIn('id', $keys->where('source', 'ocpi')->pluck('source_id'))->get()->keyBy('id');
        $rows = $keys->map(fn ($key) => $key->source === 'local' ? $this->localView($locals[$key->source_id]) : $this->networkView($networks[$key->source_id]));
        return ['data' => $rows, 'next_cursor' => $page->nextCursor()?->encode()];
    }
    public function dashboard(Member $m): array {
        $month = CarbonImmutable::now('Asia/Kuala_Lumpur')->startOfMonth();
        $monthly = ['month' => $month->format('F Y'), 'spent_cents' => 0, 'missing' => 0,
            'limit_cents' => DB::table('charging_budgets')->where('member_id', $m->id)->value('limit_cents')];
        $count = 0; $known = 0; $energy = 0; $seconds = 0; $cents = 0; $simulated = 0; $simCents = 0; $simKnown = 0; $unavailable = 0; $incomplete = 0; $pending = []; $pendingPayments = 0;
        $add = function ($ended, $kwh, $duration, $cost, bool $sim, ?string $pendingId = null, bool $unpaid = false) use ($month, &$monthly, &$count, &$known, &$energy, &$seconds, &$cents, &$simulated, &$simCents, &$simKnown, &$unavailable, &$incomplete, &$pending, &$pendingPayments) {
            if ($ended && CarbonImmutable::parse($ended)->setTimezone('Asia/Kuala_Lumpur')->isSameMonth($month)) {
                if ($cost === null) $monthly['missing']++;
                else $monthly['spent_cents'] += (int) round($cost * 100);
            }
            $count++; $energy += (int) round(($kwh ?? 0) * 1000000); $seconds += $duration ?? 0;
            if ($kwh === null || $duration === null) $incomplete++;
            if ($sim) $simulated++;
            if ($cost !== null) { $known++; $amount = (int) round($cost * 100); $cents += $amount; if ($sim) { $simCents += $amount; $simKnown++; } if ($unpaid) $pendingPayments++; }
            elseif ($pendingId) $pending[] = $pendingId;
            else $unavailable++;
        };
        foreach ($this->local($m)->lazyById(100) as $s) $add($s->end_time, $this->number($s->energy_consumed), $this->duration($s->start_time, $s->end_time), $this->number($s->net_cost ?? $s->cost), app(LocalDemoCharging::class)->simulated($s), null, $s->canPay());
        foreach ($this->network($m)->with('chargeRecord', 'partner')->lazyById(100) as $s) {
            $r = $this->networkView($s);
            $add($r['ended_at'], $r['kwh'], $r['duration_seconds'], $r['bill']['total'], $r['is_simulated'], $r['bill']['status'] === 'pending' ? $s->id : null,
                $r['is_simulated'] && $r['payment_status'] === 'unpaid');
        }
        return ['monthly_budget' => $monthly, 'currency' => 'MYR', 'completed_sessions' => $count, 'billed_sessions' => $known, 'pending_payments' => $pendingPayments, 'pending_bills' => count($pending), 'unavailable_bills' => $unavailable,
            'pending_bill_session_ids' => $pending, 'total_charging_seconds' => $seconds, 'total_energy_kwh' => $energy / 1000000,
            'total_cost' => $count && !$known ? null : $cents / 100, 'simulated_sessions' => $simulated,
            'simulated_cost' => $simulated && !$simKnown ? null : $simCents / 100, 'incomplete_sessions' => $incomplete,
            'estimated_co2_kg' => round($energy / 1000000 * 0.58, 6), 'co2_factor_kg_per_kwh' => 0.58];
    }
}
