<?php
namespace App\Services\Ocpi;
use Carbon\CarbonImmutable;
use RuntimeException;

// Deliberately limited to the fictional MYR demo: ENERGY, TIME, FLAT and daily windows.
// All money calculations use scaled integers; each line and its VAT round half-up to cents.
class DemoBilling {
    private function check(bool $ok): void { if (!$ok) throw new RuntimeException('Unsupported or inconsistent demo bill'); }
    private function scaled(mixed $n, int $scale, int $max): int {
        $this->check((is_float($n) || is_int($n)) && is_finite((float) $n) && $n >= 0 && $n <= $max && abs($n * $scale - round($n * $scale)) < 0.00001);
        return (int) round($n * $scale);
    }
    public function millis(mixed $s): int {
        $this->check(is_string($s) && preg_match('/^\d{4}-\d{2}-\d{2}T.*(?:Z|[+-]\d{2}:\d{2})$/', $s) === 1);
        return (int) CarbonImmutable::parse($s)->getTimestampMs();
    }
    private function rates(array $t, int $ms): array {
        $time = gmdate('H:i', intdiv($ms, 1000) + 8 * 3600); $rates = [];
        foreach ($t['elements'] as $e) {
            $a = $e['restrictions']['start_time'] ?? '00:00'; $b = $e['restrictions']['end_time'] ?? '24:00';
            if ($a > $b ? ($time >= $a || $time < $b) : ($time >= $a && $time < $b)) {
                foreach ($e['price_components'] as $c) $rates[$c['type']] ??= $c;
            }
        }
        return $rates;
    }
    public function calculate(array $t, string $zone, array $periods, string $endTime): array {
        $this->check($zone === 'Asia/Kuala_Lumpur' && ($t['currency'] ?? null) === 'MYR' && !empty($t['elements'])
            && !isset($t['min_price'], $t['max_price']) && !isset($t['type']));
        // Unsupported tariff caps must never silently become free charging.
        $this->check(!array_key_exists('min_price', $t) && !array_key_exists('max_price', $t));
        foreach ($t['elements'] as $e) {
            $r = $e['restrictions'] ?? []; $types = [];
            $this->check(is_array($r) && !array_diff(array_keys($r), ['start_time', 'end_time']) && !empty($e['price_components']));
            foreach ($r as $v) $this->check(is_string($v) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) === 1);
            foreach ($e['price_components'] as $c) {
                $type = $c['type'] ?? ''; $step = $c['step_size'] ?? null;
                $this->check(in_array($type, ['ENERGY', 'TIME', 'FLAT'], true) && !isset($types[$type]) && is_int($step) && $step >= 1 && $step <= 3600000);
                $types[$type] = true; $this->scaled($c['price'] ?? null, 10000, 1000); $this->scaled($c['vat'] ?? null, 100, 100);
                if ($type === 'FLAT') $this->check(!$r && $step === 1);
            }
        }
        $this->check(array_is_list($periods) && count($periods) >= 1 && count($periods) <= 1000);
        $first = $this->millis($periods[0]['start_date_time'] ?? null); $end = $this->millis($endTime);
        $this->check($end > $first && $end - $first <= 7 * 86400000);
        if (isset($t['start_date_time'])) $this->check($first >= $this->millis($t['start_date_time']));
        if (isset($t['end_date_time'])) $this->check($end <= $this->millis($t['end_date_time']));
        $lines = []; $totals = ['ENERGY' => 0, 'TIME' => 0];
        foreach ($periods as $i => $p) {
            $a = $this->millis($p['start_date_time'] ?? null); $b = isset($periods[$i + 1]) ? $this->millis($periods[$i + 1]['start_date_time'] ?? null) : $end;
            $this->check($b > $a && ($p['tariff_id'] ?? null) === $t['id'] && is_array($p['dimensions'] ?? null) && count($p['dimensions']) === 2);
            $dims = array_column($p['dimensions'], 'volume', 'type');
            $this->check(count($dims) === 2 && isset($dims['ENERGY'], $dims['TIME']) && (is_int($dims['TIME']) || is_float($dims['TIME']))
                && is_finite((float) $dims['TIME']) && abs($dims['TIME'] * 3600000 - ($b - $a)) <= 1);
            // A period must end at every tariff boundary; otherwise its energy allocation is ambiguous.
            for ($day = (int) floor(($a + 28800000) / 86400000) * 86400000 - 28800000; $day < $b; $day += 86400000) {
                foreach ($t['elements'] as $e) foreach ($e['restrictions'] ?? [] as $time) {
                    [$h, $m] = array_map('intval', explode(':', $time)); $point = $day + $h * 3600000 + $m * 60000;
                    $this->check($point <= $a || $point >= $b);
                }
            }
            $q = ['ENERGY' => $this->scaled($dims['ENERGY'], 1000000, 10000), 'TIME' => $b - $a, 'FLAT' => 1];
            $totals['ENERGY'] += $q['ENERGY']; $totals['TIME'] += $q['TIME'];
            foreach ($this->rates($t, $a) as $type => $rate) {
                if ($type === 'FLAT' && $i !== 0) continue;
                $lines[] = ['type' => $type, 'rate' => $rate, 'actual' => $q[$type], 'billed' => $q[$type],
                    'start' => $p['start_date_time'], 'end' => $periods[$i + 1]['start_date_time'] ?? $endTime];
            }
        }
        $this->check($totals['ENERGY'] <= 10000000000);
        // OCPI step_size applies once to the session, using the final component's step.
        foreach (['ENERGY', 'TIME'] as $type) {
            for ($i = count($lines) - 1; $i >= 0; $i--) if ($lines[$i]['type'] === $type) {
                $step = $lines[$i]['rate']['step_size'] * 1000;
                $lines[$i]['billed'] += intdiv($totals[$type] + $step - 1, $step) * $step - $totals[$type]; break;
            }
        }
        $rows = []; $subtotal = 0; $tax = 0;
        foreach ($lines as $l) {
            $d = match ($l['type']) { 'ENERGY' => 100000000, 'TIME' => 360000000, default => 100 };
            $cents = intdiv($l['billed'] * $this->scaled($l['rate']['price'], 10000, 1000) + intdiv($d, 2), $d);
            $vat = intdiv($cents * $this->scaled($l['rate']['vat'], 100, 100) + 5000, 10000);
            $divisor = match ($l['type']) { 'ENERGY' => 1000000, 'TIME' => 3600000, default => 1 };
            $rows[] = ['type' => $l['type'], 'start' => $l['start'], 'end' => $l['end'], 'quantity' => $l['actual'] / $divisor,
                'billed_quantity' => $l['billed'] / $divisor, 'unit' => match ($l['type']) { 'ENERGY' => 'kWh', 'TIME' => 'hour', default => 'session' },
                'unit_price' => $l['rate']['price'], 'vat_percent' => $l['rate']['vat'], 'subtotal' => $cents / 100, 'tax' => $vat / 100, 'total' => ($cents + $vat) / 100];
            $subtotal += $cents; $tax += $vat;
        }
        return ['currency' => 'MYR', 'lines' => $rows, 'subtotal' => $subtotal / 100, 'tax' => $tax / 100, 'total' => ($subtotal + $tax) / 100];
    }
}
