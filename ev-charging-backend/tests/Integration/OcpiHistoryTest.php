<?php
namespace Tests\Integration;
use App\Models\{Member, OcpiPartner, OcpiCatalogObject, OcpiChargingSession, OcpiChargeRecord};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OcpiHistoryTest extends TestCase {
    use DatabaseTransactions;
    private Member $member;
    private OcpiPartner $partner;
    private OcpiCatalogObject $location;
    protected function setUp(): void {
        parent::setUp();
        $this->assertSame('evcms_local', DB::connection()->getDatabaseName());
        config(['ocpi.enabled' => true]);
        $this->member = $this->member(); Sanctum::actingAs($this->member);
        $this->partner = OcpiPartner::create(['name' => 'Dashboard test', 'country_code' => 'MY', 'party_id' => 'HIS', 'role' => 'CPO',
            'status' => 'connected', 'is_simulated' => true, 'allowed_origin' => 'http://127.0.0.1:9000']);
        $this->location = OcpiCatalogObject::create(['ocpi_partner_id' => $this->partner->id, 'kind' => 'locations', 'country_code' => 'MY', 'party_id' => 'HIS',
            'external_id' => 'dashboard-location', 'payload' => [], 'present' => true, 'source_updated_at' => now()]);
    }
    private function member(): Member {
        return Member::create(['full_name' => 'Dashboard Test', 'phone_no' => '', 'refer_code' => Str::random(8), 'status' => 'active', 'email' => Str::uuid().'@example.test', 'password' => 'unused']);
    }
    private function demoSession(float $kwh = 0.01, int $milliseconds = 1000, string $status = 'completed', ?Member $owner = null, bool $snapshot = true): OcpiChargingSession {
        $start = \Carbon\CarbonImmutable::parse('2026-10-30T01:00:00Z');
        return OcpiChargingSession::create(['member_id' => ($owner ?? $this->member)->id, 'ocpi_partner_id' => $this->partner->id, 'location_id' => $this->location->id,
            'evse_uid' => 'bay', 'connector_id' => '1', 'evse_key' => hash('sha256', Str::uuid()), 'token_uid' => 'private-test-token', 'snapshot' => ['station' => 'History station', 'provider' => 'History provider', 'connector' => 'CCS2 · bay / 1', 'power_kw' => 50],
            'pricing_snapshot' => $snapshot ? ['tariffs' => []] : null, 'status' => $status, 'command_id' => Str::uuid(), 'command_type' => 'START_SESSION',
            'payload' => ['kwh' => $kwh, 'start_date_time' => $start->toISOString(), 'end_date_time' => $start->addMilliseconds($milliseconds)->toISOString()]]);
    }
    private function bill(OcpiChargingSession $s, float $total): void {
        OcpiChargeRecord::create(['ocpi_charging_session_id' => $s->id, 'ocpi_partner_id' => $s->ocpi_partner_id, 'external_id' => Str::uuid(),
            'payload' => [], 'breakdown' => ['currency' => 'MYR', 'total' => $total], 'payload_hash' => hash('sha256', Str::uuid())]);
    }
    public function test_history_returns_only_own_completed_demo_records_with_saved_bill_states(): void {
        $ready = $this->demoSession(0.5, 1500); $this->bill($ready, 0);
        $pending = $this->demoSession(); $legacy = $this->demoSession(snapshot: false);
        $this->demoSession(status: 'active'); $this->demoSession(status: 'failed');
        $this->demoSession(owner: $this->member());
        \Illuminate\Support\Facades\Http::fake();
        $response = $this->getJson('/api/mobile/roaming/history')->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('next_cursor', null);
        $rows = collect($response->json('data'))->keyBy('id');
        $this->assertSame('ready', $rows[$ready->id]['bill']['status']);
        $this->assertEquals(0, $rows[$ready->id]['bill']['total']);
        $this->assertSame(1, $rows[$ready->id]['duration_seconds']);
        $this->assertSame(0.5, $rows[$ready->id]['kwh']);
        $this->assertSame('pending', $rows[$pending->id]['bill']['status']);
        $this->assertNull($rows[$pending->id]['bill']['total']);
        $this->assertSame('unavailable', $rows[$legacy->id]['bill']['status']);
        foreach (['private-test-token', 'pricing_snapshot', 'payload'] as $secret) $this->assertStringNotContainsString($secret, $response->getContent());
        \Illuminate\Support\Facades\Http::assertNothingSent();
        $this->partner->update(['is_simulated' => false]);
        $this->getJson('/api/mobile/roaming/history')->assertJsonCount(0, 'data');
    }
    public function test_cursor_loads_older_records_without_duplicates_when_new_records_arrive(): void {
        $expected = [];
        for ($i = 0; $i < 35; $i++) {
            $s = $this->demoSession(); $s->update(['created_at' => now()->subDay()]); $expected[] = $s->id;
        }
        $first = $this->getJson('/api/mobile/roaming/history')->assertOk()->assertJsonCount(20, 'data');
        $cursor = $first->json('next_cursor'); $this->assertNotNull($cursor);
        $new = $this->demoSession();
        $second = $this->getJson('/api/mobile/roaming/history?cursor='.rawurlencode($cursor))->assertOk()->assertJsonCount(15, 'data')->assertJsonPath('next_cursor', null);
        $ids = array_merge(array_column($first->json('data'), 'id'), array_column($second->json('data'), 'id'));
        $this->assertCount(35, array_unique($ids));
        $this->assertEqualsCanonicalizing($expected, $ids); $this->assertNotContains($new->id, $ids);
    }
    public function test_invalid_cursors_and_non_member_access_are_rejected(): void {
        foreach (['broken', base64_encode('{}'), base64_encode('null'), base64_encode(json_encode(['id' => 'not-a-uuid', 'created_at' => 'bad', '_pointsToNextItems' => true]))] as $cursor) {
            $this->getJson('/api/mobile/roaming/history?cursor='.rawurlencode($cursor))->assertUnprocessable();
        }
        Sanctum::actingAs(new \App\Models\Admin(['id' => $this->member->id]));
        $this->getJson('/api/mobile/roaming/history')->assertForbidden();
        app('auth')->forgetGuards();
        $this->getJson('/api/mobile/roaming/history')->assertUnauthorized();
    }
}
