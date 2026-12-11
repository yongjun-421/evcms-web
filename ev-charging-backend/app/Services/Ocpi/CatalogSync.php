<?php

namespace App\Services\Ocpi;

use App\Models\OcpiCatalogObject;
use App\Models\OcpiPartner;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class CatalogSync
{
    public function __construct(private PartnerDiscovery $discovery) {}

    public function sync(OcpiPartner $partner): bool
    {
        try {
            // Serialize complete snapshots, including network reads, so a slow older fetch cannot overwrite a newer one.
            DB::transaction(function () use ($partner) {
                $p = OcpiPartner::lockForUpdate()->findOrFail($partner->id);
                if ($p->status !== 'connected' || $p->role !== 'CPO' || !$p->outgoing_token) throw new RuntimeException('Not connected');
                $snapshot = [];
                foreach (['tariffs', 'locations'] as $kind) {
                    $endpoint = collect($p->endpoints)->first(fn ($e) => $e['identifier'] === $kind && $e['role'] === 'SENDER');
                    if (!$endpoint) throw new RuntimeException('Module unavailable');
                    $items = $this->fetchPages($endpoint['url'], $p);
                    $seen = [];
                    foreach ($items as $item) {
                        $this->validate($kind, $item, $p);
                        if (isset($seen[$item['id']])) throw new RuntimeException('Duplicate identity');
                        $seen[$item['id']] = true;
                    }
                    $snapshot[$kind] = $items;
                }
                foreach ($snapshot as $kind => $items) {
                    OcpiCatalogObject::where('ocpi_partner_id', $p->id)->where('kind', $kind)->update(['present' => false]);
                    foreach ($items as $item) {
                        $row = OcpiCatalogObject::firstOrNew(['ocpi_partner_id' => $p->id, 'kind' => $kind,
                            'country_code' => $item['country_code'], 'party_id' => $item['party_id'], 'external_id' => $item['id']]);
                        if ($row->exists && $row->source_updated_at->gt(Carbon::parse($item['last_updated']))) {
                            throw new RuntimeException('Older snapshot received');
                        }
                        $row->fill(['payload' => $item, 'present' => true, 'source_updated_at' => $item['last_updated']])->save();
                    }
                }
                $p->update(['catalog_synced_at' => now(), 'catalog_error' => null]);
            });
            return true;
        } catch (\Throwable $error) {
            // Do not expose upstream payloads, private URLs or authentication details.
            $partner->update(['catalog_error' => 'Latest refresh failed. Showing the last successfully received information.']);
            return false;
        }
    }

    public function fetchPages(string $url, OcpiPartner $partner): array
    {
        $basePath = parse_url($url, PHP_URL_PATH);
        $started = microtime(true);
        $items = []; $visited = []; $total = null;
        for ($page = 0; $page < 30; $page++) {
            if (microtime(true) - $started > 12) throw new RuntimeException('Refresh time limit exceeded');
            $this->discovery->validateUrl($url, $partner);
            if (parse_url($url, PHP_URL_PATH) !== $basePath || isset($visited[$url])) throw new RuntimeException('Invalid pagination');
            $visited[$url] = true;
            $response = Http::withHeaders(['Authorization' => 'Token '.base64_encode($partner->outgoing_token)])
                ->acceptJson()->connectTimeout(2)->timeout(4)->withoutRedirecting()->get($url);
            $body = $response->json();
            $count = $response->header('X-Total-Count');
            $limit = $response->header('X-Limit');
            if (!$response->successful() || ($body['status_code'] ?? null) !== 1000
                || !is_array($body['data'] ?? null) || !array_is_list($body['data'])
                || !is_string($body['timestamp'] ?? null) || !ctype_digit((string) $count)
                || !ctype_digit((string) $limit) || (int) $limit < 1 || count($body['data']) > (int) $limit
                || (int) $count > 1000 || ($total !== null && $total !== (int) $count)) throw new RuntimeException('Invalid OCPI page');
            $total = (int) $count;
            $items = array_merge($items, $body['data']);
            if (count($items) > $total) throw new RuntimeException('Invalid count');
            $link = $response->header('Link');
            if (!$link) {
                if (count($items) !== $total) throw new RuntimeException('Incomplete snapshot');
                return $items;
            }
            if (!preg_match('/<([^>]+)>;\s*rel="?next"?/', $link, $matches)) throw new RuntimeException('Invalid next link');
            $url = $matches[1];
        }
        throw new RuntimeException('Pagination limit exceeded');
    }

    private function validate(string $kind, mixed $item, OcpiPartner $p): void
    {
        if (!is_array($item)) throw new RuntimeException('Invalid object');
        $timestamp = ['required', 'date', 'regex:/^\d{4}-\d{2}-\d{2}T.*(?:Z|[+-]\d{2}:\d{2})$/'];
        $rules = ['id' => 'required|string|max:36', 'country_code' => 'required|in:'.$p->country_code,
            'party_id' => 'required|in:'.$p->party_id, 'last_updated' => $timestamp];
        if ($kind === 'tariffs') {
            $rules += ['currency' => 'required|regex:/^[A-Z]{3}$/', 'elements' => 'required|array|min:1',
                'elements.*.price_components' => 'required|array|min:1',
                'elements.*.price_components.*.type' => 'required|in:ENERGY,FLAT,TIME,PARKING_TIME',
                'elements.*.price_components.*.price' => 'required|numeric|min:0',
                'elements.*.price_components.*.step_size' => 'required|integer|min:1',
                'elements.*.price_components.*.vat' => 'sometimes|numeric|min:0',
                'elements.*.restrictions' => 'sometimes|array',
                'elements.*.restrictions.start_time' => 'sometimes|date_format:H:i',
                'elements.*.restrictions.end_time' => 'sometimes|date_format:H:i',
                'elements.*.restrictions.start_date' => 'sometimes|date_format:Y-m-d',
                'elements.*.restrictions.end_date' => 'sometimes|date_format:Y-m-d',
                'elements.*.restrictions.day_of_week' => 'sometimes|array|min:1',
                'elements.*.restrictions.day_of_week.*' => 'in:MONDAY,TUESDAY,WEDNESDAY,THURSDAY,FRIDAY,SATURDAY,SUNDAY',
                'elements.*.restrictions.reservation' => 'sometimes|in:RESERVATION,RESERVATION_EXPIRES',
                'start_date_time' => ['sometimes', ...$timestamp],
                'end_date_time' => ['sometimes', ...$timestamp]];
            foreach (['min_kwh', 'max_kwh', 'min_current', 'max_current', 'min_power', 'max_power', 'min_duration', 'max_duration'] as $field) {
                $rules['elements.*.restrictions.'.$field] = 'sometimes|numeric|min:0';
            }
        } else {
            $rules += ['publish' => 'required|boolean', 'name' => 'sometimes|string', 'address' => 'required|string',
                'city' => 'required|string', 'country' => 'required|string|size:3', 'time_zone' => 'required|timezone',
                'coordinates.latitude' => 'required|numeric|between:-90,90', 'coordinates.longitude' => 'required|numeric|between:-180,180',
                'evses' => 'present|array', 'evses.*.uid' => 'required|string|max:36|distinct:strict',
                'evses.*.status' => 'required|in:AVAILABLE,BLOCKED,CHARGING,INOPERATIVE,OUTOFORDER,PLANNED,REMOVED,RESERVED,UNKNOWN',
                'evses.*.last_updated' => $timestamp, 'evses.*.connectors' => 'present|array',
                'evses.*.connectors.*.id' => 'required|string|max:36', 'evses.*.connectors.*.standard' => 'required|string',
                'evses.*.connectors.*.format' => 'required|in:SOCKET,CABLE',
                'evses.*.connectors.*.power_type' => 'required|in:AC_1_PHASE,AC_2_PHASE,AC_2_PHASE_SPLIT,AC_3_PHASE,DC',
                'evses.*.connectors.*.max_voltage' => 'required|integer|min:1', 'evses.*.connectors.*.max_amperage' => 'required|integer|min:1',
                'evses.*.connectors.*.max_electric_power' => 'sometimes|integer|min:1',
                'evses.*.connectors.*.tariff_ids' => 'sometimes|array', 'evses.*.connectors.*.tariff_ids.*' => 'string|max:36',
                'evses.*.connectors.*.last_updated' => $timestamp];
        }
        if (Validator::make($item, $rules)->fails()) throw new RuntimeException('Invalid catalog object');
        if ($kind === 'tariffs') {
            if (isset($item['start_date_time'], $item['end_date_time']) && Carbon::parse($item['start_date_time'])->gte(Carbon::parse($item['end_date_time']))) {
                throw new RuntimeException('Invalid tariff validity period');
            }
            foreach ($item['elements'] as $element) {
                $types = array_column($element['price_components'], 'type');
                if (count($types) !== count(array_unique($types))) throw new RuntimeException('Duplicate price dimension');
                foreach ($element['price_components'] as $rate) {
                    foreach (['price', 'vat'] as $field) {
                        if (array_key_exists($field, $rate) && ((!is_int($rate[$field]) && !is_float($rate[$field])) || !is_finite((float) $rate[$field]))) {
                            throw new RuntimeException('Price must be a JSON number');
                        }
                    }
                    if (!is_int($rate['step_size'])) throw new RuntimeException('Step size must be an integer');
                }
            }
            foreach (['min_price', 'max_price'] as $key) {
                if (isset($item[$key]) && Validator::make($item[$key], ['excl_vat' => 'required|numeric|min:0', 'incl_vat' => 'sometimes|numeric|min:0'])->fails()) {
                    throw new RuntimeException('Invalid price bounds');
                }
            }
        }
        if ($kind === 'locations' && !is_bool($item['publish'])) throw new RuntimeException('Publish must be a JSON boolean');
        if ($kind === 'locations') foreach ($item['evses'] as $evse) {
            $ids = array_column($evse['connectors'], 'id');
            if (count($ids) !== count(array_unique($ids))) throw new RuntimeException('Duplicate connector');
        }
    }
}
