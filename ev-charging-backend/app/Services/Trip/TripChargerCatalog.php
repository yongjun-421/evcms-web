<?php

namespace App\Services\Trip;

use App\Models\Charger;
use App\Models\OcpiCatalogObject;
use App\Services\Ocpi\MobileCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class TripChargerCatalog
{
    public function candidates(string $vehicleConnector, bool $includeUnavailable = false): array
    {
        $standards = $this->compatibleStandards($vehicleConnector);
        if (!$standards) return [];
        $rows = [];
        foreach (Charger::with('station')->when(!$includeUnavailable, fn ($q) => $q->where('status', 'available'))->get() as $charger) {
            if (!$charger->station || !in_array($this->standard($charger->connector_type), $standards, true)) continue;
            $station = $charger->station;
            $rows[] = [
                'source' => 'local', 'station_id' => $station->id, 'id' => 'local:'.$charger->id,
                'connector_id' => (string) $charger->id, 'power_kw' => is_numeric($charger->power_output) && $charger->power_output > 0 ? (float) $charger->power_output : null,
                'standard' => $this->standard($charger->connector_type),
                'name' => $station->name, 'lat' => (float) $station->latitude, 'lng' => (float) $station->longitude,
                'rates' => is_numeric($charger->fee) && $charger->fee >= 0
                    ? [['type' => 'ENERGY', 'price' => (float) $charger->fee, 'vat' => 0, 'step_size' => 1]] : null,
                'is_simulated' => false, 'stale' => false,
            ];
        }
        $catalog = app(MobileCatalog::class);
        foreach (OcpiCatalogObject::with('partner')->where('kind', 'locations')->where('present', true)->get() as $location) {
            if (!$location->partner || $location->partner->status !== 'connected' || !$catalog->visible($location)) continue;
            $tariffs = OcpiCatalogObject::where('ocpi_partner_id', $location->ocpi_partner_id)->where('kind', 'tariffs')
                ->where('present', true)->where('country_code', $location->country_code)->where('party_id', $location->party_id)
                ->get()->keyBy('external_id');
            foreach ($location->payload['evses'] as $evse) {
                if ($evse['status'] === 'REMOVED' || (!$includeUnavailable && $evse['status'] !== 'AVAILABLE')) continue;
                foreach ($evse['connectors'] as $connector) {
                    if (!in_array($this->standard($connector['standard']), $standards, true)) continue;
                    $rows[] = [
                        'source' => 'ocpi', 'station_id' => null,
                        'location_id' => (string) $location->id,
                        'id' => hash('sha256', json_encode([$location->id, $evse['uid'], $connector['id']])),
                        'connector_id' => $catalog->connectorKey($location, $evse['uid'], $connector['id']),
                        'standard' => $this->standard($connector['standard']),
                        'power_kw' => is_numeric($connector['max_electric_power'] ?? null) && $connector['max_electric_power'] > 0 ? $connector['max_electric_power'] / 1000 : null,
                        'name' => $location->payload['name'] ?? $location->external_id,
                        'lat' => (float) $location->payload['coordinates']['latitude'],
                        'lng' => (float) $location->payload['coordinates']['longitude'],
                        'rates' => $this->rates($connector, $tariffs),
                        'is_simulated' => $location->partner->is_simulated,
                        'stale' => $catalog->freshness($location->partner)['stale'],
                    ];
                }
            }
        }
        return collect($rows)->filter(fn ($r) => is_finite($r['lat']) && abs($r['lat']) <= 90
            && is_finite($r['lng']) && abs($r['lng']) <= 180)
            // Prefer the vehicle's own type before a compatible alternative at the same station.
            ->sortBy(fn ($r) => array_search($r['standard'], $standards, true))->values()->all();
    }

    public function compatibleStandards(string $vehicleConnector): array
    {
        $standard = $this->standard($vehicleConnector);
        // Match the existing reservation rules: CCS2 vehicles also accept Type 2 AC.
        return $standard === 'CCS2' ? ['CCS2', 'TYPE2'] : ($standard ? [$standard] : []);
    }

    private function standard(string $value): ?string
    {
        return match (strtoupper(str_replace([' ', '-', '_'], '', $value))) {
            'TYPE2', 'IEC62196T2' => 'TYPE2',
            'CCS2', 'CCS', 'COMBO2', 'IEC62196T2COMBO' => 'CCS2',
            'CHADEMO' => 'CHADEMO',
            default => null,
        };
    }

    private function rates(array $connector, Collection $tariffs): ?array
    {
        $ids = $connector['tariff_ids'] ?? [];
        if (count($ids) !== 1 || !isset($tariffs[$ids[0]])) return null;
        $tariff = $tariffs[$ids[0]]->payload;
        if ($tariff['currency'] !== 'MYR' || count($tariff['elements']) !== 1
            || isset($tariff['min_price']) || isset($tariff['max_price'])
            || (isset($tariff['start_date_time']) && CarbonImmutable::parse($tariff['start_date_time'])->isFuture())
            || (isset($tariff['end_date_time']) && CarbonImmutable::parse($tariff['end_date_time'])->lte(now()))) return null;
        $element = $tariff['elements'][0];
        if (!empty($element['restrictions'])) return null;
        foreach ($element['price_components'] as $rate) {
            if (!in_array($rate['type'], ['ENERGY', 'FLAT'], true) || !isset($rate['vat'])) return null;
        }
        return $element['price_components'];
    }
}
