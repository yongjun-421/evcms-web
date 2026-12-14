<?php

namespace App\Services\Ocpi;

use App\Models\OcpiCatalogObject;
use App\Models\OcpiPartner;
use App\Models\OcpiReservation;
use Carbon\Carbon;

class MobileCatalog
{
    public function freshness(OcpiPartner $partner): array
    {
        $stale = $partner->status !== 'connected' || $partner->catalog_error !== null
            || !$partner->catalog_synced_at || $partner->catalog_synced_at->lt(now()->subMinutes(15));
        return ['is_simulated' => $partner->is_simulated, 'synced_at' => $partner->catalog_synced_at?->toIso8601String(),
            'stale' => $stale, 'warning' => $partner->catalog_error ?? ($stale ? 'Information may be out of date. Refresh before relying on prices or availability.' : null)];
    }

    public function visible(OcpiCatalogObject $row): bool
    {
        return $row->present && $row->payload['publish'] === true
            && collect($row->payload['evses'])->contains(fn ($e) => $e['status'] !== 'REMOVED');
    }

    public function summary(OcpiCatalogObject $row): array
    {
        return ['id' => $row->id, 'name' => $row->payload['name'] ?? $row->external_id,
            'operator' => $row->payload['operator']['name'] ?? $row->partner->name,
            'latitude' => (float) $row->payload['coordinates']['latitude'],
            'longitude' => (float) $row->payload['coordinates']['longitude'],
            'connectors' => collect($this->location($row)['connectors'])->map(fn ($c) =>
                array_intersect_key([...$c, 'availability' => $c['booking'] ? 'unavailable' : $c['availability']],
                    array_flip(['standard', 'power_kw', 'availability'])))->values(),
            'address' => $row->payload['address'].', '.$row->payload['city'], ...$this->freshness($row->partner)];
    }

    public function connectorKey(OcpiCatalogObject $row, string $evseUid, string $connectorId): string
    {
        return hash('sha256', json_encode([$row->id, $evseUid, $connectorId]));
    }

    public function location(OcpiCatalogObject $row): array
    {
        $p = $row->partner; $location = $row->payload;
        $tariffs = OcpiCatalogObject::where('ocpi_partner_id', $p->id)->where('kind', 'tariffs')->where('present', true)
            ->where('country_code', $row->country_code)->where('party_id', $row->party_id)->get()->keyBy('external_id');
        $connectors = []; $updated = $row->source_updated_at;
        $busy = \App\Models\OcpiChargingSession::where('location_id', $row->id)
            ->whereNotIn('status', ['completed','failed'])->pluck('member_id', 'evse_uid')->all();
        $tickets = \Illuminate\Support\Facades\DB::table('charging_waitlist')->where('location_id', $row->id)->orderBy('id');
        $lines = $tickets->get()->groupBy('evse_uid');
        foreach ($lines as $uid => $line) {
            $head = $line->first();
            if (!isset($busy[$uid]) && (!$head->expires_at || Carbon::parse($head->expires_at)->isPast())) {
                app(ChargingQueue::class)->advanceBay($row->id, $head->evse_key);
                $lines->put($uid, (clone $tickets)->where('evse_uid', $uid)->get());
            }
        }
        $bookings = OcpiReservation::where('location_id',$row->id)->unreleased()->get()->keyBy('evse_uid');
        foreach ($location['evses'] as $evse) {
            if ($evse['status'] === 'REMOVED') continue;
            $line = $lines->get($evse['uid']);
            $head = $line?->first();
            $held = $head && $head->member_id !== auth()->id();
            $inLine = $line?->contains('member_id', auth()->id());
            $occupied = isset($busy[$evse['uid']]);
            foreach ($evse['connectors'] as $connector) {
                $booking = $bookings->get($evse['uid']);
                $mine = $booking && auth()->user() instanceof \App\Models\Member && $booking->member_id === auth()->id();
                $prices = []; $missing = [];
                foreach ($connector['tariff_ids'] ?? [] as $id) {
                    if (!isset($tariffs[$id])) { $missing[] = $id; continue; }
                    $prices[] = $this->tariff($tariffs[$id]->payload, $location['time_zone']);
                    if ($tariffs[$id]->source_updated_at->gt($updated)) $updated = $tariffs[$id]->source_updated_at;
                }
                foreach ([$evse['last_updated'], $connector['last_updated']] as $time) {
                    if (Carbon::parse($time)->gt($updated)) $updated = Carbon::parse($time);
                }
                $connectors[] = ['id' => $this->connectorKey($row, $evse['uid'], $connector['id']),
                    'label' => ($evse['physical_reference'] ?? $evse['uid']).' / '.$connector['id'],
                    'standard' => ['IEC_62196_T2_COMBO' => 'CCS2', 'IEC_62196_T2' => 'Type 2', 'CHADEMO' => 'CHAdeMO'][$connector['standard']] ?? $connector['standard'],
                    'power_kw' => isset($connector['max_electric_power']) ? $connector['max_electric_power'] / 1000 : null,
                    'charging_mine' => $occupied && $busy[$evse['uid']] === auth()->id(),
                    'turn_active' => !$occupied && (bool) $head?->expires_at,
                    'turn_mine' => !$occupied && (bool) $head?->expires_at && !$held,
                    'waiting_count' => max(0, ($line?->count() ?? 0) - (!$occupied && $head?->expires_at ? 1 : 0)),
                    'queue_open' => !$booking && !$inLine && ($occupied ? $busy[$evse['uid']] !== auth()->id() : $held),
                    'availability' => ($occupied || $held) ? 'occupied' : ($booking && (!$mine || $booking->starts_at->isFuture()) && $evse['status'] === 'AVAILABLE' ? 'unavailable'
                        : match ($evse['status']) { 'AVAILABLE' => 'available', 'CHARGING' => 'occupied', 'UNKNOWN' => 'unknown', default => 'unavailable' }),
                    'booking' => $booking ? ['mine'=>(bool)$mine,'ends_at'=>$booking->ends_at->toIso8601String()] : null,
                    'tariffs' => $prices, 'pricing_warning' => $missing ? 'Some referenced prices are missing. Confirm the complete tariff before charging.' : null];
            }
        }
        return ['id' => $row->id, 'name' => $location['name'] ?? $location['id'],
            'operator' => $location['operator']['name'] ?? $p->name, 'address' => $location['address'].', '.$location['city'],
            'last_updated' => $updated->toIso8601String(), 'connectors' => $connectors, ...$this->freshness($p)];
    }

    private function tariff(array $t, string $zone): array
    {
        $elements = [];
        foreach ($t['elements'] as $element) {
            $rates = [];
            foreach ($element['price_components'] as $rate) {
                $step = $rate['step_size'];
                $rates[] = ['type' => $rate['type'], 'price' => (float) $rate['price'],
                    'billing_increment' => match ($rate['type']) {
                        'ENERGY' => 'Billed in '.$step.' Wh increments', 'FLAT' => 'Charged once per session',
                        default => 'Billed in '.$step.' second increments',
                    }, 'tax_note' => isset($rate['vat']) ? 'Price excludes VAT; VAT '.$rate['vat'].'% applies.' : 'Price excludes VAT; VAT rate not supplied.'];
            }
            $conditions = ['Times and dates for this pricing rule use '.$zone.'.'];
            $labels = ['start_time' => 'Starts at', 'end_time' => 'Ends at', 'start_date' => 'From date', 'end_date' => 'Until date',
                'day_of_week' => 'Days', 'min_kwh' => 'Minimum energy (kWh)', 'max_kwh' => 'Maximum energy (kWh)',
                'min_current' => 'Minimum current (A)', 'max_current' => 'Maximum current (A)',
                'min_power' => 'Minimum power (kW)', 'max_power' => 'Maximum power (kW)',
                'min_duration' => 'Minimum duration (seconds)', 'max_duration' => 'Maximum duration (seconds)', 'reservation' => 'Reservation condition'];
            foreach ($element['restrictions'] ?? [] as $key => $value) {
                $conditions[] = ($labels[$key] ?? 'Provider condition '.$key).': '.(is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value);
            }
            foreach (['min_price' => 'Minimum total price', 'max_price' => 'Maximum total price'] as $key => $label) {
                if (isset($t[$key])) $conditions[] = $label.': '.$t['currency'].' '.$t[$key]['excl_vat'].' excluding VAT'
                    .(isset($t[$key]['incl_vat']) ? ' / '.$t['currency'].' '.$t[$key]['incl_vat'].' including VAT' : '').'.';
            }
            $restrictions = $element['restrictions'] ?? [];
            $label = $restrictions ? 'Conditional price' : 'Standard price';
            if (isset($restrictions['start_time'], $restrictions['end_time'])) {
                $label = $restrictions['start_time'].'–'.$restrictions['end_time']
                    .($restrictions['end_time'] < $restrictions['start_time'] ? ' (next day)' : '')
                    .' · '.$zone;
            }
            $elements[] = ['label' => $label, 'rates' => $rates, 'conditions' => $conditions];
        }
        $status = isset($t['start_date_time']) && Carbon::parse($t['start_date_time'])->isFuture() ? 'upcoming'
            : (isset($t['end_date_time']) && Carbon::parse($t['end_date_time'])->lte(now()) ? 'expired' : 'active');
        return ['id' => $t['id'], 'name' => 'Tariff '.$t['id'], 'currency' => $t['currency'], 'status' => $status,
            'valid_from' => $t['start_date_time'] ?? null, 'valid_to' => $t['end_date_time'] ?? null,
            'tax_note' => 'Prices are per component and exclude VAT. See each component for its VAT rate. Rules may apply at different times; this screen is not a final cost calculation.',
            'elements' => $elements];
    }
}
