<?php
namespace App\Services\Ocpi;

use App\Models\{Member, Vehicle, OcpiCatalogObject, OcpiChargingSession, OcpiPartner};
use Illuminate\Support\Facades\{DB, Http, Validator};
use Illuminate\Support\Str;
use Carbon\Carbon;
use RuntimeException;

class ChargingFlow {
    public function enabled(): void {
        abort_unless(config('ocpi.enabled') && app()->environment(['local', 'testing']), 404);
    }
    private function endpoint(OcpiPartner $p, string $module, string $role): string {
        if (!$p->is_simulated || $p->status !== 'connected' || !$p->outgoing_token) throw new RuntimeException('Partner unavailable');
        $entry = collect($p->endpoints)->first(fn ($e) => $e['identifier'] === $module && $e['role'] === $role);
        if (!$entry) throw new RuntimeException('Module unavailable');
        app(PartnerDiscovery::class)->validateUrl($entry['url'], $p);
        return rtrim($entry['url'], '/');
    }
    private function client(OcpiPartner $p) {
        return Http::withHeaders(['Authorization' => 'Token '.base64_encode($p->outgoing_token)])
            ->acceptJson()->connectTimeout(2)->timeout(5)->withoutRedirecting();
    }
    public function start(Member $member, string $locationId, string $connectorKey, int $vehicleId, array $driverLocation, float $initialSoc = 50, float $targetSoc = 100, bool $rfid = false, ?int $ticketId = null): OcpiChargingSession {
        $this->enabled();
        Validator::make(['initial_soc' => $initialSoc], ['initial_soc' => 'required|numeric|min:0|lt:100'])->validate();
        Validator::make(['initial_soc' => $initialSoc, 'target_soc' => $targetSoc], ['target_soc' => 'required|numeric|gt:initial_soc|lte:100'])->validate();
        $session = DB::transaction(function () use ($member, $locationId, $connectorKey, $vehicleId, $driverLocation, $initialSoc, $targetSoc, $rfid, $ticketId) {
            Member::whereKey($member->id)->lockForUpdate()->firstOrFail();
            $vehicle = Vehicle::with('model.brand')->where('member_id', $member->id)->lockForUpdate()->find($vehicleId);
            abort_unless($vehicle, 422, 'The selected vehicle is no longer available. Please choose one of your vehicles.');
            abort_if(OcpiChargingSession::where('member_id', $member->id)->whereNotIn('status', ['completed', 'failed'])->exists(), 409, 'You already have a pending or active demo session. Open Demo sessions.');
            $row = OcpiCatalogObject::with('partner')->where('kind', 'locations')->lockForUpdate()->findOrFail($locationId);
            $catalog = app(MobileCatalog::class);
            abort_unless($row->partner->is_simulated && $catalog->visible($row), 422, 'This station is not available for simulated charging.');
            app(\App\Services\ChargingProximity::class)->assertNearby($driverLocation,
                $row->payload['coordinates']['latitude'] ?? null, $row->payload['coordinates']['longitude'] ?? null);
            abort_if($catalog->freshness($row->partner)['stale'], 409, 'Refresh provider information before starting.');
            try { $this->endpoint($row->partner, 'commands', 'RECEIVER'); $this->endpoint($row->partner, 'sessions', 'SENDER'); }
            catch (\Throwable $e) { abort(503, 'The simulated provider is not ready for charging.'); }
            $chosen = null; $evse = null;
            foreach ($row->payload['evses'] as $e) foreach ($e['connectors'] as $c) {
                if (hash('sha256', json_encode([$row->id, $e['uid'], $c['id']])) === $connectorKey) { $chosen = $c; $evse = $e; }
            }
            abort_unless($chosen && $evse['status'] === 'AVAILABLE', 409, 'This connector is not available.');
            $booking = \App\Models\OcpiReservation::where('location_id',$row->id)->where('evse_uid',$evse['uid'])->unreleased()->first();
            abort_if($booking && $booking->member_id !== $member->id,409,'This bay is reserved for another driver during this time.');
            abort_if($booking && $booking->starts_at->isFuture(),409,'Your reservation has not started yet. Start charging during your booking window.');
            $display = collect($catalog->location($row)['connectors'])->firstWhere('id', $connectorKey);
            abort_unless($display && !$display['pricing_warning'] && collect($display['tariffs'])->contains(fn ($t) => $t['status'] === 'active'), 409, 'Current pricing is unavailable. Choose another connector.');
            $evseKey = hash('sha256', $row->id.':'.$evse['uid']);
            abort_if(OcpiChargingSession::where('evse_key', $evseKey)->whereNotIn('status', ['completed', 'failed'])->exists(), 409, 'This charger already has a pending or active session.');
            app(ChargingQueue::class)->claim($member, $evseKey, $connectorKey, $ticketId);
            return OcpiChargingSession::create([
                'member_id' => $member->id, 'ocpi_partner_id' => $row->ocpi_partner_id, 'location_id' => $row->id,
                'evse_uid' => $evse['uid'], 'connector_id' => $chosen['id'], 'evse_key' => $evseKey,
                'token_uid' => substr(hash_hmac('sha256', (string) $member->id, config('app.key')), 0, 32),
                'pricing_snapshot' => ['location' => $row->payload, 'evse' => $evse, 'connector' => $chosen,
                    'tariffs' => OcpiCatalogObject::where('ocpi_partner_id', $row->ocpi_partner_id)->where('kind', 'tariffs')
                        ->where('present', true)->whereIn('external_id', $chosen['tariff_ids'] ?? [])->get()->pluck('payload')->all()],
                'snapshot' => ['start_method' => $rfid ? 'simulated_rfid' : 'app', 'station' => $row->payload['name'] ?? $row->external_id, 'provider' => $row->payload['operator']['name'] ?? $row->partner->name,
                    'connector' => $display['standard'].' · '.$display['label'], 'power_kw' => $display['power_kw'],
                    'vehicle_id' => $vehicle->id, 'vehicle' => trim(($vehicle->model?->brand?->name ?? '').' '.($vehicle->model?->name ?? 'Vehicle')),
                    'license_plate' => $vehicle->license_plate,
                    // User-entered starting level, not vehicle telemetry. Freeze for this session.
                    'battery_simulation' => [
                        'starting_percent' => $initialSoc,
                        'target_percent' => $targetSoc,
                        'capacity_kwh' => is_numeric($vehicle->model?->battery_capacity) && (float) $vehicle->model->battery_capacity > 0
                            ? (float) $vehicle->model->battery_capacity : 60,
                        'capacity_assumed' => !is_numeric($vehicle->model?->battery_capacity) || (float) $vehicle->model->battery_capacity <= 0,
                    ]],
                'status' => 'pending_start', 'command_id' => (string) Str::uuid(), 'command_type' => 'START_SESSION',
                'command_deadline' => now()->addSeconds(30),
            ]);
        });
        try {
            // Private, authenticated setup for our loopback simulator; the OCPI command stays standard.
            $partner = $session->partner;
            abort_unless($partner->is_simulated && $partner->allowed_origin === 'http://127.0.0.1:9000', 503);
            $url = $partner->allowed_origin.'/simulation/charging-targets';
            app(PartnerDiscovery::class)->validateUrl($url, $partner);
            $battery = $session->snapshot['battery_simulation'];
            $response = $this->client($partner)->post($url, ['authorization_reference' => $session->id,
                'energy_kwh' => round($battery['capacity_kwh'] * ($targetSoc - $initialSoc) / 100, 6)]);
            if (!$response->successful() || $response->json('status_code') !== 1000 || $response->json('data.configured') !== true) {
                throw new RuntimeException('Target not configured');
            }
        } catch (\Throwable) {
            // START_SESSION has not been sent, so this attempt can safely fail without energising a bay.
            $session->update(['status' => 'failed', 'command_result' => 'FAILED', 'warning' => 'The target battery level could not be configured. Charging did not start.']);
            abort(503, 'Could not set the target battery level. Charging did not start. Please try again.');
        }
        $this->send($session);
        return $session->fresh();
    }
    public function stop(OcpiChargingSession $session): OcpiChargingSession {
        $this->enabled();
        $send = DB::transaction(function () use ($session) {
            $s = OcpiChargingSession::lockForUpdate()->findOrFail($session->id);
            if (in_array($s->status, ['completed', 'pending_stop'])) return false;
            abort_unless($s->status === 'active' && $s->external_session_id, 409, 'Wait for the provider to confirm this session.');
            $s->update(['status' => 'pending_stop', 'command_id' => (string) Str::uuid(), 'command_type' => 'STOP_SESSION',
                'command_result' => null, 'command_deadline' => now()->addSeconds(30), 'warning' => null]);
            return true;
        });
        if ($send) $this->send($session->fresh());
        return $session->fresh();
    }
    private function send(OcpiChargingSession $s): void {
        $p = $s->partner;
        $body = ['response_url' => config('ocpi.base_url').'/2.2.1/commands/'.$s->command_id];
        if ($s->command_type === 'START_SESSION') {
            $body += ['location_id' => $s->location->external_id, 'evse_uid' => $s->evse_uid, 'connector_id' => $s->connector_id,
                'authorization_reference' => $s->id, 'token' => [
                    'country_code' => config('ocpi.role.country_code'), 'party_id' => config('ocpi.role.party_id'),
                    'uid' => $s->token_uid, 'type' => 'APP_USER', 'contract_id' => 'MY-FYP-'.substr($s->token_uid, 0, 16),
                    'issuer' => 'FYP demo', 'valid' => true, 'whitelist' => 'NEVER', 'last_updated' => now()->toIso8601String()]];
        } else $body['session_id'] = $s->external_session_id;
        try {
            $url = $this->endpoint($p, 'commands', 'RECEIVER').'/'.$s->command_type;
            $response = $this->client($p)->post($url, $body);
            $data = $response->json();
            if (!$response->successful() || ($data['status_code'] ?? null) !== 1000
                || !in_array($data['data']['result'] ?? null, ['ACCEPTED', 'REJECTED', 'NOT_SUPPORTED', 'UNKNOWN_SESSION'], true)
                || !is_int($data['data']['timeout'] ?? null) || $data['data']['timeout'] < 1 || $data['data']['timeout'] > 300) throw new RuntimeException('Invalid command response');
            $result = $data['data']['result'];
            if ($result !== 'ACCEPTED') { $this->result($s->id, $s->command_id, $result); return; }
            DB::transaction(function () use ($s, $data) {
                $current = OcpiChargingSession::lockForUpdate()->findOrFail($s->id);
                if ($current->command_id === $s->command_id && !$current->command_result) $current->update(['command_deadline' => now()->addSeconds($data['data']['timeout'])]);
            });
        } catch (\Throwable $e) {
            // A request may have reached the provider. Do not retry or release the charger blindly.
            OcpiChargingSession::whereKey($s->id)->where('command_id', $s->command_id)->whereIn('status', ['pending_start', 'pending_stop'])
                ->update(['warning' => 'Command delivery is unconfirmed. Checking the provider; do not start another session.']);
        }
    }
    public function result(string $sessionId, string $commandId, string $result): void {
        DB::transaction(function () use ($sessionId, $commandId, $result) {
            $s = OcpiChargingSession::lockForUpdate()->findOrFail($sessionId);
            if ($s->command_id !== $commandId || $s->command_result !== null) return;
            $values = ['command_result' => $result];
            if ($result !== 'ACCEPTED' && in_array($s->status, ['pending_start', 'pending_stop'])) {
                $values += ['status' => $s->command_type === 'START_SESSION' ? 'failed' : 'active',
                    'warning' => $s->command_type === 'START_SESSION' ? 'The provider did not start charging.' : 'The provider did not stop charging. You can try stopping again.'];
            }
            $s->update($values);
        });
    }
    public function refresh(OcpiChargingSession $session): OcpiChargingSession {
        if (in_array($session->status, ['completed', 'failed'])) return $session;
        $p = $session->partner;
        try {
            $base = $this->endpoint($p, 'sessions', 'SENDER');
            $url = $base.'?date_from='.rawurlencode($session->created_at->copy()->subMinutes(5)->toIso8601String()).'&limit=100';
            $seen = []; $items = []; $total = null; $started = microtime(true);
            for ($page = 0; ; $page++) {
                if ($page >= 10 || microtime(true) - $started > 12 || isset($seen[$url])) throw new RuntimeException('Session pagination limit');
                app(PartnerDiscovery::class)->validateUrl($url, $p);
                if (parse_url($url, PHP_URL_PATH) !== parse_url($base, PHP_URL_PATH)) throw new RuntimeException('Invalid session page');
                $seen[$url] = true;
                $r = $this->client($p)->get($url); $body = $r->json(); $count = $r->header('X-Total-Count');
                if (!$r->successful() || ($body['status_code'] ?? null) !== 1000 || !is_array($body['data'] ?? null)
                    || !array_is_list($body['data']) || !ctype_digit((string) $count) || (int) $count > 1000
                    || ($total !== null && $total !== (int) $count)) throw new RuntimeException('Invalid sessions response');
                $total = (int) $count; $items = array_merge($items, $body['data']);
                if (count($items) > $total) throw new RuntimeException('Invalid count');
                $link = $r->header('Link');
                if (!$link) { if (count($items) !== $total) throw new RuntimeException('Incomplete sessions'); break; }
                if (!preg_match('/<([^>]+)>;\s*rel="?next"?/', $link, $match)) throw new RuntimeException('Invalid next page');
                $url = $match[1];
            }
            $matches = array_values(array_filter($items, fn ($d) => is_array($d) && ($d['authorization_reference'] ?? null) === $session->id));
            if (count($matches) > 1) throw new RuntimeException('Ambiguous session');
            if (!$matches) {
                if ($session->command_deadline?->isPast()) $session->update(['warning' => 'No current session confirmation received. Status is unknown; refresh again when the provider is reachable.']);
                return $session->fresh();
            }
            $d = $matches[0];
            $time = ['required', 'date', 'regex:/^\d{4}-\d{2}-\d{2}T.*(?:Z|[+-]\d{2}:\d{2})$/'];
            if (Validator::make($d, ['id' => 'required|string|max:36', 'status' => 'required|in:PENDING,ACTIVE,COMPLETED',
                'start_date_time' => $time, 'last_updated' => $time, 'end_date_time' => ['sometimes', ...$time],
                'currency' => 'required|regex:/^[A-Z]{3}$/', 'kwh' => 'required|numeric|min:0'])->fails()
                || (!is_int($d['kwh']) && !is_float($d['kwh'])) || !is_finite((float) $d['kwh'])
                || ($d['country_code'] ?? null) !== $p->country_code || ($d['party_id'] ?? null) !== $p->party_id
                || ($d['location_id'] ?? null) !== $session->location->external_id || ($d['evse_uid'] ?? null) !== $session->evse_uid
                || ($d['connector_id'] ?? null) !== $session->connector_id || ($d['cdr_token']['uid'] ?? null) !== $session->token_uid
                || ($d['cdr_token']['type'] ?? null) !== 'APP_USER' || ($d['auth_method'] ?? null) !== 'COMMAND'
                || ($d['cdr_token']['country_code'] ?? null) !== config('ocpi.role.country_code')
                || ($d['cdr_token']['party_id'] ?? null) !== config('ocpi.role.party_id')
                || Carbon::parse($d['last_updated'])->gt(now()->addMinutes(5))
                || Carbon::parse($d['last_updated'])->lt(Carbon::parse($d['start_date_time']))
                || (isset($d['end_date_time']) && ($d['status'] !== 'COMPLETED' || Carbon::parse($d['end_date_time'])->gt(Carbon::parse($d['last_updated']))))
                || ($d['status'] === 'COMPLETED' && (!isset($d['end_date_time']) || Carbon::parse($d['end_date_time'])->lt(Carbon::parse($d['start_date_time'])))))
                throw new RuntimeException('Invalid session payload');
            DB::transaction(function () use ($session, $d) {
                $s = OcpiChargingSession::lockForUpdate()->findOrFail($session->id);
                if (in_array($s->status, ['completed', 'failed'])) return;
                if (($s->external_session_id && $s->external_session_id !== $d['id'])
                    || ($s->payload && (Carbon::parse($d['last_updated'])->lt(Carbon::parse($s->payload['last_updated'])) || $d['kwh'] < $s->payload['kwh']))) throw new RuntimeException('Session regressed');
                if (($s->payload['status'] ?? null) === 'ACTIVE' && ($d['status'] === 'PENDING'
                    || !Carbon::parse($d['start_date_time'])->equalTo(Carbon::parse($s->payload['start_date_time'])))) throw new RuntimeException('Session start changed');
                $status = match ($d['status']) { 'COMPLETED' => 'completed', 'ACTIVE' => $s->status === 'pending_stop' ? 'pending_stop' : 'active', default => $s->status };
                $warning = null;
                if ($status === 'pending_stop' && $s->command_deadline?->isPast()) {
                    // Confirmed still ACTIVE after timeout: allow an explicit new stop, never an automatic resend.
                    if ($d['status'] === 'ACTIVE' && Carbon::parse($d['last_updated'])->gte($s->command_deadline)) {
                        $status = 'active';
                        $warning = 'Stop was not confirmed. The provider still reports charging; try stopping again.';
                    } else $warning = 'Stop was not confirmed and the provider reading is old. Check again before retrying.';
                }
                $s->update(['external_session_id' => $d['id'], 'payload' => $d, 'status' => $status, 'synced_at' => now(), 'warning' => $warning]);
            });
        } catch (\Throwable $e) {
            OcpiChargingSession::whereKey($session->id)->whereNotIn('status', ['completed', 'failed'])
                ->update(['warning' => 'Could not verify the session with the provider. Displayed readings may be out of date.']);
        }
        $latest = $session->fresh();
        if ($latest->status === 'completed') {
            app(ChargingQueue::class)->advanceBay($latest->location_id, $latest->evse_key);
        }
        return $latest;
    }
    public function view(OcpiChargingSession $s): array {
        $p = $s->payload;
        $cost = is_array($p['total_cost'] ?? null) ? ($p['total_cost']['incl_vat'] ?? null) : null;
        $costEstimate = ($p['currency'] ?? null) === 'MYR' && (is_float($cost) || is_int($cost))
            && is_finite((float) $cost) && $cost >= 0 && abs($cost * 100 - round($cost * 100)) < 0.00001
            ? ['currency' => 'MYR', 'total' => (float) $cost] : null;
        $demo = $s->snapshot['battery_simulation'] ?? null;
        $battery = null;
        // Never invent progress before a confirmed meter reading, or for legacy sessions.
        if ($demo && $p && in_array($s->status, ['active', 'pending_stop', 'completed'])
            && is_numeric($demo['capacity_kwh'] ?? null) && $demo['capacity_kwh'] > 0) {
            $target = $demo['target_percent'] ?? 100;
            $percent = round(min($target, max(0, $demo['starting_percent'] + (float) $p['kwh'] / $demo['capacity_kwh'] * 100)), 1);
            $battery = ['source' => 'simulated', 'percent' => $percent, 'remaining_percent' => round(100 - $percent, 1),
                'starting_percent' => $demo['starting_percent'], 'capacity_kwh' => $demo['capacity_kwh'],
                'target_percent' => $target,
                'capacity_assumed' => $demo['capacity_assumed']];
        }
        return ['id' => $s->id, 'location_id' => $s->location_id, 'vehicle_id' => null, 'vehicle' => null, 'license_plate' => null,
            ...$s->snapshot, 'status' => $s->status, 'is_simulated' => true,
            'battery' => $battery,
            'cost_estimate' => $costEstimate,
            'kwh' => $p ? (float) $p['kwh'] : null, 'started_at' => $p['start_date_time'] ?? null,
            'ended_at' => $p['end_date_time'] ?? null, 'updated_at' => $s->synced_at?->toIso8601String(),
            'warning' => $s->warning, 'created_at' => $s->created_at->toIso8601String()];
    }
}

