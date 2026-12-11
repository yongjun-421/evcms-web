<?php
namespace Tests\Integration;
use App\Models\{Member, OcpiPartner, OcpiCatalogObject, OcpiChargingSession, OcpiChargeRecord};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OcpiDashboardTest extends TestCase {
    use DatabaseTransactions;
    private Member $member;
    private OcpiPartner $partner;
    private OcpiCatalogObject $location;
    protected function setUp(): void {
        parent::setUp();
        $this->assertSame('evcms_local', DB::connection()->getDatabaseName());
        config(['ocpi.enabled' => true]);
        $this->member = $this->member(); Sanctum::actingAs($this->member);
        $this->partner = OcpiPartner::create(['name' => 'Dashboard test', 'country_code' => 'MY', 'party_id' => 'DSH', 'role' => 'CPO',
            'status' => 'connected', 'is_simulated' => true, 'allowed_origin' => 'http://127.0.0.1:9000']);
        $this->location = OcpiCatalogObject::create(['ocpi_partner_id' => $this->partner->id, 'kind' => 'locations', 'country_code' => 'MY', 'party_id' => 'DSH',
            'external_id' => 'dashboard-location', 'payload' => [], 'present' => true, 'source_updated_at' => now()]);
    }
    private function member(): Member {
        return Member::create(['full_name' => 'Dashboard Test', 'phone_no' => '', 'refer_code' => Str::random(8), 'status' => 'active', 'email' => Str::uuid().'@example.test', 'password' => 'unused']);
    }
    private function demoSession(float $kwh = 0.01, int $milliseconds = 1000, string $status = 'completed', ?Member $owner = null, bool $snapshot = true): OcpiChargingSession {
        $start = \Carbon\CarbonImmutable::parse('2026-10-30T01:00:00Z');
        return OcpiChargingSession::create(['member_id' => ($owner ?? $this->member)->id, 'ocpi_partner_id' => $this->partner->id, 'location_id' => $this->location->id,
            'evse_uid' => 'bay', 'connector_id' => '1', 'evse_key' => hash('sha256', Str::uuid()), 'token_uid' => 'private-test-token', 'snapshot' => [],
            'pricing_snapshot' => $snapshot ? ['tariffs' => []] : null, 'status' => $status, 'command_id' => Str::uuid(), 'command_type' => 'START_SESSION',
            'payload' => ['kwh' => $kwh, 'start_date_time' => $start->toISOString(), 'end_date_time' => $start->addMilliseconds($milliseconds)->toISOString()]]);
    }
    private function bill(OcpiChargingSession $s, float $total): void {
        OcpiChargeRecord::create(['ocpi_charging_session_id' => $s->id, 'ocpi_partner_id' => $s->ocpi_partner_id, 'external_id' => Str::uuid(),
            'payload' => [], 'breakdown' => ['total' => $total], 'payload_hash' => hash('sha256', Str::uuid())]);
    }
    public function test_only_own_completed_demo_sessions_are_counted_with_exact_money_and_duration_units(): void {
        $this->bill($this->demoSession(0.3, 400), 0.1);
        $this->bill($this->demoSession(0.2, 800), 0.2);
        $this->demoSession(999, 60000, 'active'); $this->demoSession(999, 60000, 'failed');
        $this->demoSession(999, 60000, 'completed', $this->member());
        $r = $this->getJson('/api/mobile/roaming/dashboard')->assertOk()
            ->assertJsonPath('data.completed_sessions', 2)->assertJsonPath('data.total_energy_kwh', 0.5)
            ->assertJsonPath('data.total_charging_seconds', 1)->assertJsonPath('data.total_cost', 0.3)
            ->assertJsonPath('data.estimated_co2_kg', 0.29)->assertJsonPath('data.co2_factor_kg_per_kwh', 0.58)
            ->assertJsonPath('data.pending_bills', 0)->assertJsonPath('data.pending_bill_session_ids', []);
        $this->assertStringNotContainsString('private-test-token', $r->getContent());
        $this->partner->update(['is_simulated' => false]);
        $this->getJson('/api/mobile/roaming/dashboard')->assertJsonPath('data.completed_sessions', 0)->assertJsonPath('data.total_cost', 0);
    }
    public function test_pending_and_legacy_bills_are_not_presented_as_free_charging(): void {
        $pending = $this->demoSession(); $this->demoSession(snapshot: false);
        $this->getJson('/api/mobile/roaming/dashboard')->assertOk()->assertJsonPath('data.total_cost', null)
            ->assertJsonPath('data.pending_bills', 1)->assertJsonPath('data.unavailable_bills', 1)
            ->assertJsonPath('data.pending_bill_session_ids.0', $pending->id)->assertJsonPath('data.total_charging_seconds', 2);
        $this->bill($pending, 0);
        $this->getJson('/api/mobile/roaming/dashboard')->assertJsonPath('data.total_cost', 0)
            ->assertJsonPath('data.billed_sessions', 1)->assertJsonPath('data.unavailable_bills', 1)->assertJsonPath('data.pending_bills', 0);
    }
    public function test_summary_includes_history_beyond_the_recent_session_list_limit(): void {
        for ($i = 0; $i < 35; $i++) $this->demoSession();
        $this->getJson('/api/mobile/roaming/dashboard')->assertOk()->assertJsonPath('data.completed_sessions', 35)
            ->assertJsonPath('data.total_energy_kwh', 0.35)->assertJsonPath('data.total_charging_seconds', 35)
            ->assertJsonCount(35, 'data.pending_bill_session_ids');
    }
    public function test_new_account_has_empty_totals_and_disabled_demo_is_hidden(): void {
        $this->getJson('/api/mobile/roaming/dashboard')->assertOk()->assertJsonPath('data.completed_sessions', 0)
            ->assertJsonPath('data.total_cost', 0)->assertJsonPath('data.total_charging_seconds', 0);
        config(['ocpi.enabled' => false]);
        $this->getJson('/api/mobile/roaming/dashboard')->assertNotFound();
    }
}
