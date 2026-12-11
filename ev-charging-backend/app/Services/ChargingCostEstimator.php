<?php
namespace App\Services;

use App\Models\{Charger, Station, OcpiPartner, OcpiCatalogObject};
use App\Services\Ocpi\{DemoBilling, MobileCatalog};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\{DB, Validator};
use RuntimeException;

class ChargingCostEstimator {
    public function options(string $source, string $id): array {
        return DB::transaction(function () use ($source, $id) {
            $context = $this->context($source, $id);
            return [...$context['location'], 'connectors' => array_map(fn ($c) => [
                ...$c['display'], 'can_estimate' => $c['reason'] === null, 'unavailable_reason' => $c['reason'],
            ], $context['connectors'])];
        });
    }
    public function estimate(string $source, string $id, string $connectorId, string $mode, string $value, ?CarbonImmutable $startsAt = null): array {
        return DB::transaction(function () use ($source, $id, $connectorId, $mode, $value, $startsAt) {
            $context = $this->context($source, $id);
            $connector = collect($context['connectors'])->first(fn ($c) => $c['display']['id'] === $connectorId);
            abort_unless($connector, 422, 'Choose a connector from this charging station.');
            abort_if($connector['reason'] !== null, 409, $connector['reason'] ?? 'Pricing is unavailable.');
            $powerW = $connector['power_w'];
            $number = (float) $value;
            abort_unless(is_finite($number) && $number > 0 && $number <= ($mode === 'energy' ? 10000 : 10080), 422, 'Enter a positive charging amount within the supported range.');
            if ($mode === 'energy') {
                $energy = (int) round($number * 1000000);
                $duration = (int) round($energy * 3600 / $powerW);
            } else {
                $duration = (int) round($number * 60000);
                $energy = (int) round($powerW * $duration / 3600);
            }
            abort_unless($duration >= 1 && $duration <= 604800000 && $energy >= 1 && $energy <= 10000000000,
                422, 'This estimate must fit within seven days and 10,000 kWh. Reduce the amount or duration.');
            $start = ($startsAt ?? CarbonImmutable::now('UTC'))->utc()->startOfSecond();
            $startMs = $start->getTimestampMs(); $endMs = $startMs + $duration;
            $end = CarbonImmutable::createFromTimestampMs($endMs, 'UTC');
            $tariff = $connector['tariff'] ?? null;
            abort_if($tariff && ((isset($tariff['start_date_time']) && CarbonImmutable::parse($tariff['start_date_time'])->gt($start))
                || (isset($tariff['end_date_time']) && CarbonImmutable::parse($tariff['end_date_time'])->lt($end))),
                409, 'The tariff does not cover the estimated charging period.');
            try {
                $bill = $source === 'local' ? $this->localBill($connector['fee'], $energy, $start->toISOString(), $end->toISOString())
                    : $this->partnerBill($connector['tariff'], $energy, $startMs, $endMs);
            } catch (RuntimeException $e) {
                abort(409, 'This tariff cannot be estimated for the selected charging period. Check the prices or choose another connector.');
            }
            return ['is_estimate' => true, ...$context['location'], 'connector_id' => $connectorId,
                'connector' => $connector['display']['label'].' · '.$connector['display']['standard'],
                'mode' => $mode, 'input_value' => $number, 'power_kw' => $powerW / 1000,
                'estimated_energy_kwh' => $energy / 1000000, 'duration_minutes' => $duration / 60000,
                'starts_at' => $start->toISOString(), 'ends_at' => $end->toISOString(),
                'tariff_id' => $connector['tariff']['id'] ?? 'LOCAL-'.$connectorId, 'breakdown' => $bill,
                'assumptions' => 'Assumes constant charging at '.($powerW / 1000).' kW, starting at the time shown. Actual charging power, duration and final cost may differ.'];
        });
    }
    private function context(string $source, string $id): array {
        if ($source === 'local') return $this->local($id);
        abort_unless($source === 'ocpi' && !Validator::make(['id' => $id], ['id' => 'required|uuid'])->fails(), 404);
        abort_unless(config('ocpi.enabled') && app()->environment(['local', 'testing']), 404);
        $first = OcpiCatalogObject::where('kind', 'locations')->findOrFail($id);
        // Follow catalog synchronization's partner -> location -> tariff lock order.
        $partner = OcpiPartner::whereKey($first->ocpi_partner_id)->sharedLock()->firstOrFail();
        $row = OcpiCatalogObject::where('kind', 'locations')->sharedLock()->findOrFail($id);
        $row->setRelation('partner', $partner); $catalog = app(MobileCatalog::class);
        abort_unless($catalog->visible($row) && $partner->is_simulated && $partner->role === 'CPO', 404);
        $freshness = $catalog->freshness($partner);
        $reason = $freshness['stale'] ? 'Current prices could not be verified. Refresh prices before estimating.' : null;
        if (($row->payload['time_zone'] ?? null) !== 'Asia/Kuala_Lumpur') $reason = 'This station time zone is not supported for cost estimates.';
        $tariffs = OcpiCatalogObject::where('ocpi_partner_id', $partner->id)->where('kind', 'tariffs')->where('present', true)
            ->where('country_code', $row->country_code)->where('party_id', $row->party_id)->orderBy('id')->sharedLock()->get()->keyBy('external_id');
        $connectors = [];
        foreach ($row->payload['evses'] as $evse) {
            if ($evse['status'] === 'REMOVED') continue;
            foreach ($evse['connectors'] as $c) {
                $ids = $c['tariff_ids'] ?? [];
                $tariff = count($ids) === 1 ? $tariffs->get($ids[0])?->payload : null;
                $power = $this->power($c['max_electric_power'] ?? null);
                $unavailable = $reason ?? (!$power ? 'Connector power is unavailable. A charging estimate cannot be calculated.'
                    : (!$tariff ? 'A single complete tariff is required for this connector.'
                    : (($tariff['currency'] ?? null) !== 'MYR' ? 'Only MYR tariffs are supported for cost estimates.' : null)));
                if ($unavailable === null && ((isset($tariff['start_date_time']) && CarbonImmutable::parse($tariff['start_date_time'])->isFuture())
                    || (isset($tariff['end_date_time']) && CarbonImmutable::parse($tariff['end_date_time'])->lte(now())))) {
                    $unavailable = 'This connector does not have an active tariff. Refresh prices before estimating.';
                }
                $standard = match ($c['standard']) { 'IEC_62196_T2_COMBO' => 'CCS2', 'IEC_62196_T2' => 'Type 2', 'CHADEMO' => 'CHAdeMO', default => $c['standard'] };
                $connectors[] = ['display' => ['id' => $catalog->connectorKey($row, $evse['uid'], $c['id']),
                    'label' => ($evse['physical_reference'] ?? $evse['uid']).' / '.$c['id'], 'standard' => $standard,
                    'power_kw' => $power ? $power / 1000 : null,
                    'availability' => match ($evse['status']) { 'AVAILABLE' => 'available', 'CHARGING' => 'occupied', default => 'unavailable' }],
                    'power_w' => $power, 'tariff' => $tariff, 'reason' => $unavailable];
            }
        }
        return ['location' => ['source' => 'ocpi', 'location_id' => $row->id, 'station' => $row->payload['name'] ?? $row->external_id,
            'provider' => $row->payload['operator']['name'] ?? $partner->name, 'time_zone' => 'Asia/Kuala_Lumpur',
            'is_simulated' => true, 'stale' => $freshness['stale']], 'connectors' => $connectors];
    }
    private function local(string $id): array {
        abort_unless(ctype_digit($id) && filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false, 404);
        $station = Station::whereKey($id)->sharedLock()->firstOrFail();
        $connectors = Charger::where('station_id', $station->id)->orderBy('id')->sharedLock()->get()->map(function ($c) {
            $power = $this->power(is_numeric($c->power_output) ? (float) $c->power_output * 1000 : null);
            $fee = $c->fee !== null && is_numeric($c->fee) && $c->fee >= 0 && $c->fee <= 1000 ? (float) $c->fee : null;
            return ['display' => ['id' => (string) $c->id, 'label' => 'Charger '.$c->id, 'standard' => $c->connector_type ?: 'Connector',
                'power_kw' => $power ? $power / 1000 : null, 'availability' => strtolower((string) $c->status)],
                'power_w' => $power, 'fee' => $fee, 'reason' => !$power ? 'Connector power is unavailable. A charging estimate cannot be calculated.'
                    : ($fee === null ? 'The charging price is unavailable.' : null)];
        })->all();
        return ['location' => ['source' => 'local', 'location_id' => (string) $station->id, 'station' => $station->name,
            'provider' => $station->operator ?: 'Local charging network', 'time_zone' => 'Asia/Kuala_Lumpur',
            'is_simulated' => false, 'stale' => false], 'connectors' => $connectors];
    }
    private function power(mixed $value): ?int {
        return is_numeric($value) && is_finite((float) $value) && $value > 0 && $value <= 10000000
            && abs((float) $value - round((float) $value)) < 0.00001 ? (int) round((float) $value) : null;
    }
    private function localBill(float $fee, int $energy, string $start, string $end): array {
        $cents = intdiv($energy * (int) round($fee * 100) + 500000, 1000000);
        return ['currency' => 'MYR', 'lines' => [['type' => 'ENERGY', 'start' => $start, 'end' => $end,
            'quantity' => $energy / 1000000, 'billed_quantity' => $energy / 1000000, 'unit' => 'kWh',
            'unit_price' => $fee, 'vat_percent' => 0, 'subtotal' => $cents / 100, 'tax' => 0, 'total' => $cents / 100]],
            'subtotal' => $cents / 100, 'tax' => 0, 'total' => $cents / 100];
    }
    private function partnerBill(array $tariff, int $energy, int $start, int $end): array {
        $cuts = [$start, $end];
        foreach ($tariff['elements'] ?? [] as $element) {
            $restrictions = $element['restrictions'] ?? [];
            if ($restrictions && (!isset($restrictions['start_time'], $restrictions['end_time'])
                || array_diff(array_keys($restrictions), ['start_time', 'end_time']))) throw new RuntimeException('Unsupported tariff window');
        }
        // The supported demo tariffs use daily time windows in Malaysia (UTC+8).
        for ($day = (int) floor(($start + 28800000) / 86400000) * 86400000 - 28800000; $day < $end; $day += 86400000) {
            foreach ($tariff['elements'] ?? [] as $element) foreach ($element['restrictions'] ?? [] as $time) {
                if (!is_string($time) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) throw new RuntimeException('Unsupported tariff window');
                [$hour, $minute] = array_map('intval', explode(':', $time)); $point = $day + $hour * 3600000 + $minute * 60000;
                if ($point > $start && $point < $end) $cuts[] = $point;
            }
        }
        $cuts = array_values(array_unique($cuts)); sort($cuts); $periods = [];
        for ($i = 0; $i < count($cuts) - 1; $i++) {
            $a = $cuts[$i]; $b = $cuts[$i + 1]; $time = gmdate('H:i', intdiv($a, 1000) + 28800);
            $covered = false;
            foreach ($tariff['elements'] ?? [] as $element) {
                $from = $element['restrictions']['start_time'] ?? '00:00'; $until = $element['restrictions']['end_time'] ?? '24:00';
                if (($from > $until ? ($time >= $from || $time < $until) : ($time >= $from && $time < $until)) && !empty($element['price_components'])) $covered = true;
            }
            if (!$covered) throw new RuntimeException('Tariff does not cover this period');
            $before = intdiv($energy * ($a - $start), $end - $start); $after = intdiv($energy * ($b - $start), $end - $start);
            $periods[] = ['start_date_time' => CarbonImmutable::createFromTimestampMs($a, 'UTC')->toISOString(), 'tariff_id' => $tariff['id'],
                'dimensions' => [['type' => 'ENERGY', 'volume' => ($after - $before) / 1000000], ['type' => 'TIME', 'volume' => round(($b - $a) / 3600000, 9)]]];
        }
        return app(DemoBilling::class)->calculate($tariff, 'Asia/Kuala_Lumpur', $periods, CarbonImmutable::createFromTimestampMs($end, 'UTC')->toISOString());
    }
}
