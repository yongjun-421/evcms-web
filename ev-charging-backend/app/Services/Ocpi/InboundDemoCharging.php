<?php

namespace App\Services\Ocpi;

use App\Models\OcpiPartner;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class InboundDemoCharging
{
    private const LOCATION = 'FYP-DEMO-STATION';
    private const EVSE = 'FYP-DEMO-EVSE';

    public function start(OcpiPartner $provider, string $uid): ?string
    {
        app(ChargingFlow::class)->enabled();
        if (!preg_match('/^[a-zA-Z0-9_-]{1,36}$/D', $uid)) {
            throw new RuntimeException('Enter a demo RFID token of up to 36 letters, numbers, hyphens or underscores.');
        }
        if (!$provider->is_simulated || $provider->role !== 'EMSP' || $provider->status !== 'connected'
            || !$provider->outgoing_token) {
            throw new RuntimeException('Connect the simulated driver provider first.');
        }

        $endpoint = collect($provider->endpoints)->first(fn ($e) =>
            $e['identifier'] === 'tokens' && $e['role'] === 'SENDER');
        $base = $endpoint['url'] ?? null;
        if (!is_string($base) || parse_url($base, PHP_URL_QUERY) !== null) {
            throw new RuntimeException('The driver provider has no usable Tokens endpoint.');
        }
        $url = rtrim($base, '/').'/'.rawurlencode($uid).'/authorize?type=RFID';
        app(PartnerDiscovery::class)->validateUrl($url, $provider);
        try {
            $response = Http::withHeaders(['Authorization' => 'Token '.base64_encode($provider->outgoing_token)])
                ->acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(8)
                ->post($url, ['location_id' => self::LOCATION, 'evse_uids' => [self::EVSE]]);
        } catch (ConnectionException) {
            throw new RuntimeException('The driver provider is unavailable.');
        }

        $body = $response->json();
        if ($response->notFound() && ($body['status_code'] ?? null) === 2004) return null;
        if (!$response->ok() || ($body['status_code'] ?? null) !== 1000 || !is_string($body['timestamp'] ?? null)) {
            throw new RuntimeException('The provider did not confirm authorization.');
        }
        $authorization = $body['data'] ?? [];
        if (in_array($authorization['allowed'] ?? null, ['BLOCKED', 'EXPIRED', 'NO_CREDIT', 'NOT_ALLOWED'], true)) {
            return null;
        }
        $token = $authorization['token'] ?? [];
        $location = $authorization['location'] ?? [];
        $reference = $authorization['authorization_reference'] ?? null;
        $contract = $token['contract_id'] ?? null;
        if (($authorization['allowed'] ?? null) !== 'ALLOWED'
            || ($token['valid'] ?? null) !== true || ($token['type'] ?? null) !== 'RFID'
            || ($token['country_code'] ?? null) !== $provider->country_code || ($token['party_id'] ?? null) !== $provider->party_id
            || !is_string($token['uid'] ?? null) || strcasecmp($token['uid'], $uid) !== 0
            || !is_string($contract) || !preg_match('/^[\x21-\x7E]{1,36}$/D', $contract)
            || !is_string($reference) || !preg_match('/^[\x21-\x7E]{1,36}$/D', $reference)
            || ($location['location_id'] ?? null) !== self::LOCATION || !is_array($location['evse_uids'] ?? null)
            || !in_array(self::EVSE, $location['evse_uids'], true)) {
            throw new RuntimeException('The authorization did not match the driver or demo charging point.');
        }

        return DB::transaction(function () use ($provider, $token, $reference) {
            $current = OcpiPartner::lockForUpdate()->findOrFail($provider->id);
            if (!$current->is_simulated || $current->role !== 'EMSP' || $current->status !== 'connected'
                || $current->incoming_token_hash !== $provider->incoming_token_hash) {
                throw new RuntimeException('The provider connection changed. Try again.');
            }
            $id = (string) Str::uuid();
            $sessions = DB::table('ocpi_inbound_demo_sessions');
            if ((clone $sessions)->where('ocpi_partner_id', $provider->id)
                ->whereRaw('lower(authorization_reference) = ?', [strtolower($reference)])->exists()) {
                throw new RuntimeException('This authorization reference was already used.');
            }
            $sessions->insert([
                'id' => $id, 'ocpi_partner_id' => $provider->id,
                'authorization_reference' => $reference,
                'cdr_token' => json_encode(array_intersect_key($token, array_flip([
                    'country_code', 'party_id', 'uid', 'type', 'contract_id',
                ])), JSON_THROW_ON_ERROR),
                'location_id' => self::LOCATION, 'evse_uid' => self::EVSE, 'connector_id' => '1',
                'status' => 'ACTIVE', 'started_at' => now(),
            ]);
            return $id;
        });
    }
}
