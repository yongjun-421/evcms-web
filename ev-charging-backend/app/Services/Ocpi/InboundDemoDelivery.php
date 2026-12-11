<?php

namespace App\Services\Ocpi;

use App\Models\OcpiPartner;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class InboundDemoDelivery
{
    public function finish(string $id): void
    {
        app(ChargingFlow::class)->enabled();
        DB::transaction(function () use ($id) {
            $session = $this->load($id);
            if ($session->final_cdr !== null) return;

            $start = CarbonImmutable::parse($session->started_at)->utc();
            // Keep old or abandoned demo runs bounded to one hour of simulated energy.
            $seconds = max(1, min(3600, now()->getTimestamp() - $start->getTimestamp()));
            $end = $start->addSeconds($seconds)->toIso8601String();
            $kwh = round(12 * $seconds / 3600, 6);
            $tariff = [
                ...$this->owner(), 'id' => 'FYP-INBOUND-ENERGY-V1', 'currency' => 'MYR',
                'last_updated' => '2026-01-01T00:00:00Z',
                'elements' => [['price_components' => [['type' => 'ENERGY', 'price' => 0.60, 'vat' => 6, 'step_size' => 1]]]],
            ];
            $periods = [['start_date_time' => $start->toIso8601String(), 'tariff_id' => $tariff['id'], 'dimensions' => [
                ['type' => 'ENERGY', 'volume' => $kwh], ['type' => 'TIME', 'volume' => $seconds / 3600],
            ]]];
            $bill = app(DemoBilling::class)->calculate($tariff, 'Asia/Kuala_Lumpur', $periods, $end);
            $cost = ['excl_vat' => $bill['subtotal'], 'incl_vat' => $bill['total']];
            $cdr = [
                ...$this->identity($session), 'session_id' => $id, 'end_date_time' => $end,
                'cdr_location' => [
                    'id' => $session->location_id, 'name' => 'FYP Demo Station', 'address' => 'FYP Demo Campus',
                    'city' => 'Kuala Lumpur', 'country' => 'MYS', 'coordinates' => ['latitude' => '3.1390', 'longitude' => '101.6869'],
                    'evse_uid' => $session->evse_uid, 'evse_id' => 'MY*FYP*EDEMO', 'connector_id' => $session->connector_id,
                    'connector_standard' => 'IEC_62196_T2', 'connector_format' => 'SOCKET', 'connector_power_type' => 'AC_3_PHASE',
                ],
                'tariffs' => [$tariff], 'charging_periods' => $periods, 'total_cost' => $cost, 'total_energy_cost' => $cost,
                'total_energy' => $kwh, 'total_time' => $seconds / 3600, 'last_updated' => $end,
            ];
            $this->sessions()->where('id', $id)->update([
                'status' => 'COMPLETED', 'final_cdr' => json_encode($cdr, JSON_THROW_ON_ERROR),
            ]);
        });
    }

    public function sync(string $id): array
    {
        app(ChargingFlow::class)->enabled();
        foreach (['active', 'completed', 'cdr'] as $stage) {
            DB::transaction(function () use ($id, $stage) {
                $session = $this->load($id);
                $column = $stage.'_sent_at';
                if ($session->$column || ($stage !== 'active' && $session->final_cdr === null)) return;
                if ($stage === 'cdr' && $session->completed_sent_at === null) return;

                $cdr = $stage === 'active' ? null : json_decode($session->final_cdr, true, flags: JSON_THROW_ON_ERROR);
                $payload = $stage === 'cdr' ? $cdr : $this->sessionPayload($session, $cdr);
                $provider = OcpiPartner::find($session->ocpi_partner_id);
                $this->deliver($provider, $stage, $payload);
                $this->sessions()->where('id', $id)->update([$column => now()]);
            });
        }
        $session = $this->sessions()->where('id', $id)->first();
        return [
            'active' => $session->active_sent_at !== null,
            'completed' => $session->completed_sent_at !== null,
            'cdr' => $session->cdr_sent_at !== null,
        ];
    }

    private function sessions(): Builder
    {
        return DB::table('ocpi_inbound_demo_sessions');
    }

    private function load(string $id): object
    {
        $session = Str::isUuid($id) ? $this->sessions()->where('id', $id)->lockForUpdate()->first() : null;
        if (!$session) throw new RuntimeException('Inbound demo session not found.');
        return $session;
    }

    private function owner(): array
    {
        return array_intersect_key(config('ocpi.demo_cpo_role'), array_flip(['country_code', 'party_id']));
    }

    private function identity(object $session): array
    {
        return [
            ...$this->owner(), 'id' => $session->id, 'currency' => 'MYR',
            'start_date_time' => CarbonImmutable::parse($session->started_at)->utc()->toIso8601String(),
            'cdr_token' => json_decode($session->cdr_token, true, flags: JSON_THROW_ON_ERROR),
            'auth_method' => 'AUTH_REQUEST', 'authorization_reference' => $session->authorization_reference,
        ];
    }

    private function sessionPayload(object $session, ?array $cdr): array
    {
        $payload = [
            ...$this->identity($session), 'location_id' => $session->location_id, 'evse_uid' => $session->evse_uid,
            'connector_id' => $session->connector_id, 'kwh' => 0, 'status' => 'ACTIVE',
        ];
        if (!$cdr) return $payload + ['last_updated' => $payload['start_date_time']];
        return array_replace($payload, [
            'status' => 'COMPLETED', 'kwh' => $cdr['total_energy'], 'end_date_time' => $cdr['end_date_time'],
            'charging_periods' => $cdr['charging_periods'], 'total_cost' => $cdr['total_cost'], 'last_updated' => $cdr['last_updated'],
        ]);
    }

    private function deliver(OcpiPartner $provider, string $stage, array $payload): void
    {
        if (!$provider->is_simulated || $provider->role !== 'EMSP' || $provider->status !== 'connected' || !$provider->outgoing_token) {
            throw new RuntimeException('Connect the simulated driver provider first.');
        }
        $isCdr = $stage === 'cdr';
        $module = $isCdr ? 'cdrs' : 'sessions';
        $endpoint = collect($provider->endpoints)->first(fn ($e) => $e['identifier'] === $module && $e['role'] === 'RECEIVER');
        $base = $endpoint['url'] ?? null;
        if (!is_string($base) || parse_url($base, PHP_URL_QUERY) !== null) {
            throw new RuntimeException('Restart the MY-DRV simulator with --driver-provider --connect to discover its delivery endpoints.');
        }
        $url = $isCdr ? $base : rtrim($base, '/')."/{$payload['country_code']}/{$payload['party_id']}/{$payload['id']}";
        $discovery = app(PartnerDiscovery::class);
        $discovery->validateUrl($url, $provider);
        try {
            $request = Http::withHeaders(['Authorization' => 'Token '.base64_encode($provider->outgoing_token)])
                ->acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(8);
            $response = $isCdr ? $request->post($url, $payload) : $request->put($url, $payload);
        } catch (ConnectionException) {
            throw new RuntimeException('The driver provider is unavailable. Delivery is pending.');
        }
        if (!$response->successful() || $response->json('status_code') !== 1000) {
            throw new RuntimeException("The driver provider did not acknowledge the {$stage} record. Delivery is pending.");
        }
        if ($isCdr) $discovery->validateUrl($response->header('Location'), $provider);
    }
}
