<?php

namespace App\Services\Ocpi;

use App\Models\OcpiPartner;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PartnerDiscovery
{
    public function validateUrl(string $url, OcpiPartner $partner): void
    {
        $parts = parse_url($url);
        $origin = parse_url($partner->allowed_origin);
        // Pin all callbacks to an operator-provisioned origin. Never follow redirects.
        if (!$parts || !$origin || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])
            || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            || ($parts['scheme'] ?? '') !== ($origin['scheme'] ?? '')
            || strtolower($parts['host'] ?? '') !== strtolower($origin['host'] ?? '')
            || ($parts['port'] ?? (($parts['scheme'] ?? '') === 'https' ? 443 : 80)) !== ($origin['port'] ?? (($origin['scheme'] ?? '') === 'https' ? 443 : 80))) {
            throw new RuntimeException('Partner endpoint does not match its approved origin');
        }
    }

    private function get(string $url, string $token, OcpiPartner $partner): array
    {
        $this->validateUrl($url, $partner);
        $response = Http::withHeaders(['Authorization' => 'Token '.base64_encode($token)])
            ->acceptJson()->connectTimeout(3)->timeout(8)->withoutRedirecting()->get($url);
        $body = $response->json();
        if (!$response->successful() || !is_array($body) || ($body['status_code'] ?? null) !== 1000
            || !is_array($body['data'] ?? null) || !is_string($body['timestamp'] ?? null)) {
            throw new RuntimeException('Partner returned an invalid OCPI response');
        }
        return $body['data'];
    }

    public function discover(string $url, string $token, OcpiPartner $partner): array
    {
        $versions = $this->get($url, $token, $partner);
        $version = collect($versions)->first(fn ($v) => is_array($v) && ($v['version'] ?? null) === '2.2.1');
        if (!is_string($version['url'] ?? null)) throw new RuntimeException('Partner does not support OCPI 2.2.1');
        $details = $this->get($version['url'], $token, $partner);
        if (($details['version'] ?? null) !== '2.2.1' || !is_array($details['endpoints'] ?? null)) {
            throw new RuntimeException('Invalid version details');
        }
        $credentials = false;
        foreach ($details['endpoints'] as $endpoint) {
            if (!is_array($endpoint) || !is_string($endpoint['url'] ?? null) || !is_string($endpoint['identifier'] ?? null)
                || !in_array($endpoint['role'] ?? null, ['SENDER', 'RECEIVER'], true)) {
                throw new RuntimeException('Invalid endpoint');
            }
            $this->validateUrl($endpoint['url'], $partner);
            $credentials = $credentials || $endpoint['identifier'] === 'credentials';
        }
        if (!$credentials) throw new RuntimeException('Missing credentials endpoint');
        return $details['endpoints'];
    }
}
