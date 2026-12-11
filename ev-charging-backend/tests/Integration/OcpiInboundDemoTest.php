<?php

namespace Tests\Integration;

use App\Models\OcpiPartner;
use App\Services\Ocpi\InboundDemoCharging;
use App\Services\Ocpi\InboundDemoDelivery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class OcpiInboundDemoTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = 'http://127.0.0.1:9001/ocpi/2.2.1/tokens';
    private OcpiPartner $provider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('evcms_local', DB::connection()->getDatabaseName());
        config(['ocpi.enabled' => true]);
        $this->provider = OcpiPartner::create([
            'name' => 'Test driver provider', 'country_code' => 'MY', 'party_id' => 'TDR', 'role' => 'EMSP',
            'is_simulated' => true, 'status' => 'connected', 'allowed_origin' => 'http://127.0.0.1:9001',
            'incoming_token' => 'test-inbound-credential', 'incoming_token_hash' => hash('sha256', 'test-inbound-credential'),
            'outgoing_token' => 'test-outbound-credential',
            'endpoints' => [['identifier' => 'tokens', 'role' => 'SENDER', 'url' => self::URL]],
        ]);
        Http::preventStrayRequests();
    }

    private function authorization(): array
    {
        return ['allowed' => 'ALLOWED', 'authorization_reference' => 'TEST-REF',
            'token' => ['country_code' => 'MY', 'party_id' => 'TDR', 'uid' => 'TEST-RFID', 'type' => 'RFID',
                'contract_id' => 'MY-TDR-DEMO', 'valid' => true],
            'location' => ['location_id' => 'FYP-DEMO-STATION', 'evse_uids' => ['FYP-DEMO-EVSE']]];
    }

    private function envelope(array $data): array
    {
        return ['status_code' => 1000, 'timestamp' => now()->toIso8601String(), 'data' => $data];
    }

    public function test_authorized_rfid_starts_a_session_without_a_member_and_cannot_be_replayed(): void
    {
        $auth = ['Authorization' => 'Token '.base64_encode('test-inbound-credential')];
        $this->getJson('/ocpi/2.2.1/credentials', $auth)->assertOk()->assertJsonPath('data.roles.0.role', 'CPO');
        $this->getJson('/ocpi/2.2.1', $auth)->assertOk()->assertJsonCount(1, 'data.endpoints');
        Http::fake([self::URL.'/TEST-RFID/authorize?type=RFID' => Http::sequence()
            ->push($this->envelope($this->authorization()))
            ->push($this->envelope(array_replace($this->authorization(), ['authorization_reference' => 'test-ref'])))]);

        $flow = app(InboundDemoCharging::class);
        $id = $flow->start($this->provider, 'TEST-RFID');
        $this->assertDatabaseHas('ocpi_inbound_demo_sessions', ['id' => $id, 'ocpi_partner_id' => $this->provider->id,
            'authorization_reference' => 'TEST-REF', 'status' => 'ACTIVE', 'evse_uid' => 'FYP-DEMO-EVSE']);
        Http::assertSent(fn ($r) => $r->method() === 'POST'
            && $r->hasHeader('Authorization', 'Token '.base64_encode('test-outbound-credential'))
            && $r->data() === ['location_id' => 'FYP-DEMO-STATION', 'evse_uids' => ['FYP-DEMO-EVSE']]);
        $this->expectExceptionMessage('This authorization reference was already used.');
        $flow->start($this->provider, 'TEST-RFID');
    }

    public function test_unknown_blocked_and_mismatched_tokens_do_not_create_sessions(): void
    {
        $blocked = array_replace($this->authorization(), ['allowed' => 'BLOCKED']);
        $wrongEvse = array_replace($this->authorization(), [
            'location' => ['location_id' => 'FYP-DEMO-STATION', 'evse_uids' => ['OTHER-EVSE']],
        ]);
        Http::fake([self::URL.'/*' => Http::sequence()->push(['status_code' => 2004], 404)
            ->push($this->envelope($blocked))->push($this->envelope($wrongEvse))->pushStatus(503)]);
        $flow = app(InboundDemoCharging::class);
        $this->assertNull($flow->start($this->provider, 'UNKNOWN'));
        $this->assertNull($flow->start($this->provider, 'TEST-RFID'));
        foreach (['The authorization did not match', 'The provider did not confirm'] as $message) {
            try {
                $flow->start($this->provider, 'TEST-RFID');
                $this->fail('An unconfirmed authorization started a session.');
            } catch (RuntimeException $error) {
                $this->assertStringContainsString($message, $error->getMessage());
            }
        }
        $this->assertDatabaseMissing('ocpi_inbound_demo_sessions', ['ocpi_partner_id' => $this->provider->id]);
    }

    public function test_existing_session_sends_active_completed_and_one_final_record_after_a_retry(): void
    {
        $origin = 'http://127.0.0.1:9001/ocpi/2.2.1';
        $this->provider->update(['endpoints' => [
            ...$this->provider->endpoints,
            ['identifier' => 'sessions', 'role' => 'RECEIVER', 'url' => $origin.'/sessions'],
            ['identifier' => 'cdrs', 'role' => 'RECEIVER', 'url' => $origin.'/cdrs'],
        ]]);
        Http::fake([
            self::URL.'/*' => Http::response($this->envelope($this->authorization())),
            $origin.'/sessions/MY/FYP/*' => Http::response(['status_code' => 1000]),
            $origin.'/cdrs' => Http::sequence()->pushStatus(503)->push(['status_code' => 1000], 201,
                ['Location' => $origin.'/cdrs/example']),
        ]);
        $id = app(InboundDemoCharging::class)->start($this->provider, 'TEST-RFID');
        $this->travel(30)->minutes();
        $delivery = app(InboundDemoDelivery::class);
        $delivery->finish($id);
        try {
            $delivery->sync($id);
            $this->fail('The failed CDR delivery was acknowledged.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('Delivery is pending', $error->getMessage());
        }
        $session = DB::table('ocpi_inbound_demo_sessions')->where('id', $id)->first();
        $this->assertNotNull($session->active_sent_at);
        $this->assertNotNull($session->completed_sent_at);
        $this->assertNull($session->cdr_sent_at);

        $this->travel(15)->minutes();
        $delivery->finish($id);
        $this->assertSame(['active' => true, 'completed' => true, 'cdr' => true], $delivery->sync($id));
        $delivery->sync($id);
        Http::assertSentCount(5);
        $sent = Http::recorded()->map(fn ($pair) => $pair[0])->values();
        $this->assertSame('ACTIVE', $sent[1]['status']);
        $this->assertSame('COMPLETED', $sent[2]['status']);
        $this->assertSame($id, $sent[4]['session_id']);
        $this->assertSame('TEST-REF', $sent[4]['authorization_reference']);
        $this->assertEquals(6, $sent[4]['total_energy']);
        $this->assertEquals(0.5, $sent[4]['total_time']);
        $this->assertSame(['excl_vat' => 3.6, 'incl_vat' => 3.82], $sent[4]['total_cost']);
        $this->assertSame($sent[3]->data(), $sent[4]->data());
    }
}
