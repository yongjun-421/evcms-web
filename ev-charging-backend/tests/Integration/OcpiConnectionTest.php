<?php

namespace Tests\Integration;

use App\Models\OcpiPartner;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OcpiConnectionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('evcms_local', DB::connection()->getDatabaseName());
        config(['ocpi.enabled' => true, 'ocpi.base_url' => 'http://127.0.0.1:8000/ocpi']);
        Http::preventStrayRequests();
    }

    private function partner(): OcpiPartner
    {
        return OcpiPartner::create(['name' => 'Test partner', 'country_code' => 'MY', 'party_id' => 'TST', 'role' => 'EMSP',
            'status' => 'pending', 'allowed_origin' => 'http://127.0.0.1:9000', 'incoming_token' => 'bootstrap-test',
            'incoming_token_hash' => hash('sha256', 'bootstrap-test'), 'bootstrap_expires_at' => now()->addHour()]);
    }

    private function auth(string $token = 'bootstrap-test'): array
    {
        return ['Authorization' => 'Token '.base64_encode($token)];
    }

    private function payload(array $overrides = []): array
    {
        return array_replace_recursive(['token' => 'partner-secret', 'url' => 'http://127.0.0.1:9000/ocpi/versions',
            'roles' => [['role' => 'EMSP', 'country_code' => 'MY', 'party_id' => 'TST', 'business_details' => ['name' => 'Test partner']]]], $overrides);
    }

    private function fakeDiscovery(string $version = '2.2.1', ?array $endpoints = null): void
    {
        $wrap = fn ($data) => Http::response(['status_code' => 1000, 'timestamp' => now()->toIso8601String(), 'data' => $data]);
        Http::fake([
            'http://127.0.0.1:9000/ocpi/versions' => $wrap([['version' => $version, 'url' => 'http://127.0.0.1:9000/ocpi/2.2.1']]),
            'http://127.0.0.1:9000/ocpi/2.2.1' => $wrap(['version' => $version, 'endpoints' => $endpoints ?? [
                ['identifier' => 'credentials', 'role' => 'SENDER', 'url' => 'http://127.0.0.1:9000/ocpi/2.2.1/credentials'],
            ]]),
        ]);
    }

    private function register(): string
    {
        return $this->postJson('/ocpi/2.2.1/credentials', $this->payload(), $this->auth())
            ->assertOk()->assertJsonPath('status_code', 1000)->json('data.token');
    }

    public function test_discovery_requires_valid_base64_credentials_and_enabled_demo(): void
    {
        $this->partner();
        $this->getJson('/ocpi/versions')->assertUnauthorized();
        $this->getJson('/ocpi/versions', ['Authorization' => 'Bearer bootstrap-test'])->assertUnauthorized();
        $this->getJson('/ocpi/versions', ['Authorization' => 'Token bootstrap-test'])->assertUnauthorized();
        $this->getJson('/ocpi/versions', $this->auth())->assertOk()->assertJsonPath('data.0.version', '2.2.1');
        $this->getJson('/ocpi/2.2.1', $this->auth())->assertJsonCount(2, 'data.endpoints')->assertJsonPath('data.endpoints.0.identifier', 'credentials')
            ->assertJsonPath('data.endpoints.1.identifier', 'commands')->assertJsonPath('data.endpoints.1.role', 'SENDER');
        config(['ocpi.enabled' => false]);
        $this->getJson('/ocpi/versions', $this->auth())->assertNotFound();
    }

    public function test_expired_bootstrap_cannot_register(): void
    {
        $this->partner()->update(['bootstrap_expires_at' => now()->subMinute()]);
        $this->postJson('/ocpi/2.2.1/credentials', $this->payload(), $this->auth())->assertUnauthorized();
        Http::assertNothingSent();
    }

    public function test_registration_discovers_partner_encrypts_tokens_and_invalidates_bootstrap(): void
    {
        $partner = $this->partner();
        $this->fakeDiscovery();
        $token = $this->register();
        $this->assertNotSame('bootstrap-test', $token);
        $this->assertSame('connected', $partner->fresh()->status);
        $this->assertSame('partner-secret', $partner->fresh()->outgoing_token);
        $stored = DB::table('ocpi_partners')->find($partner->id);
        $this->assertNotSame('partner-secret', $stored->outgoing_token);
        $this->assertNotSame($token, $stored->incoming_token);
        $this->assertArrayNotHasKey('outgoing_token', $partner->fresh()->toArray());
        Http::assertSentCount(2);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Token '.base64_encode('partner-secret')));
        $this->getJson('/ocpi/versions', $this->auth())->assertUnauthorized();
        $this->getJson('/ocpi/2.2.1/credentials', $this->auth($token))->assertJsonPath('data.token', $token);
        $this->postJson('/ocpi/2.2.1/credentials', $this->payload(), $this->auth($token))->assertStatus(405);
    }

    public function test_rotation_revokes_old_token_and_delete_revokes_connection(): void
    {
        $partner = $this->partner();
        $this->fakeDiscovery();
        $token = $this->register();
        $new = $this->putJson('/ocpi/2.2.1/credentials', $this->payload(['token' => 'rotated-partner']), $this->auth($token))
            ->assertJsonPath('status_code', 1000)->json('data.token');
        $this->getJson('/ocpi/versions', $this->auth($token))->assertUnauthorized();
        $this->assertSame('rotated-partner', $partner->fresh()->outgoing_token);
        $this->deleteJson('/ocpi/2.2.1/credentials', [], $this->auth($new))->assertJsonPath('status_code', 1000);
        $this->getJson('/ocpi/versions', $this->auth($new))->assertUnauthorized();
        $this->assertSame('disconnected', $partner->fresh()->status);
        $this->assertNull($partner->fresh()->outgoing_token);
    }

    public function test_identity_and_body_validation_prevent_network_requests(): void
    {
        $this->partner();
        $this->postJson('/ocpi/2.2.1/credentials', $this->payload(['roles' => [['party_id' => 'BAD']]]), $this->auth())
            ->assertStatus(400)->assertJsonPath('status_code', 2001);
        $this->postJson('/ocpi/2.2.1/credentials', [], $this->auth())->assertStatus(400);
        Http::assertNothingSent();
    }

    public function test_unapproved_callback_origin_is_rejected_without_network_access(): void
    {
        $p = $this->partner();
        $this->postJson('/ocpi/2.2.1/credentials', $this->payload(['url' => 'http://169.254.169.254/metadata']), $this->auth())
            ->assertOk()->assertJsonPath('status_code', 3001);
        Http::assertNothingSent();
        $this->assertSame('pending', $p->fresh()->status);
    }

    public function test_unsupported_version_does_not_connect(): void
    {
        $p = $this->partner();
        $this->fakeDiscovery('2.1.1');
        $this->postJson('/ocpi/2.2.1/credentials', $this->payload(), $this->auth())->assertJsonPath('status_code', 3001);
        $this->assertSame('pending', $p->fresh()->status);
    }

    public function test_missing_credentials_endpoint_does_not_connect(): void
    {
        $p = $this->partner();
        $this->fakeDiscovery('2.2.1', []);
        $this->postJson('/ocpi/2.2.1/credentials', $this->payload(), $this->auth())->assertJsonPath('status_code', 3001);
        $this->assertSame('pending', $p->fresh()->status);
    }

    public function test_redirect_is_not_followed_and_does_not_connect(): void
    {
        $p = $this->partner();
        Http::fake(['http://127.0.0.1:9000/ocpi/versions' => Http::response('', 302, ['Location' => 'http://127.0.0.1:8000/private'])]);
        $this->postJson('/ocpi/2.2.1/credentials', $this->payload(), $this->auth())->assertJsonPath('status_code', 3001);
        Http::assertSentCount(1);
        $this->assertSame('pending', $p->fresh()->status);
    }

    public function test_discovered_endpoint_cannot_escape_approved_origin(): void
    {
        $this->partner();
        $this->fakeDiscovery('2.2.1', [['identifier' => 'credentials', 'role' => 'SENDER', 'url' => 'http://127.0.0.1:8000/private']]);
        $this->postJson('/ocpi/2.2.1/credentials', $this->payload(), $this->auth())->assertJsonPath('status_code', 3001);
        Http::assertSentCount(2);
    }

    public function test_failed_rotation_preserves_working_credentials(): void
    {
        $p = $this->partner();
        $this->fakeDiscovery();
        $token = $this->register();
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response(['error' => 'offline'], 503)]);
        $this->putJson('/ocpi/2.2.1/credentials', $this->payload(['token' => 'new-secret']), $this->auth($token))->assertJsonPath('status_code', 3001);
        $this->assertSame('partner-secret', $p->fresh()->outgoing_token);
        $this->getJson('/ocpi/versions', $this->auth($token))->assertOk();
    }

    public function test_pending_partner_cannot_read_rotate_or_delete_credentials(): void
    {
        $this->partner();
        $this->getJson('/ocpi/2.2.1/credentials', $this->auth())->assertStatus(405);
        $this->putJson('/ocpi/2.2.1/credentials', $this->payload(), $this->auth())->assertStatus(405);
        $this->deleteJson('/ocpi/2.2.1/credentials', [], $this->auth())->assertStatus(405);
    }
}
