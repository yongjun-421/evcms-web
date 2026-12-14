<?php
namespace Tests\Integration;
use App\Models\{Member, OcpiPartner, OcpiCatalogObject, OcpiChargingSession, OcpiChargeRecord};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChargingRecordsTest extends TestCase {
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
    public function test_monthly_budget_filters_owner_and_month_and_counts_each_bill_once(): void {
        $url = '/api/mobile/charging/budget';
        $dashboard = '/api/mobile/charging/dashboard';
        $this->travelTo(\Carbon\Carbon::parse('2026-10-31 23:59:00', 'Asia/Kuala_Lumpur'));
        $this->putJson($url, ['limit_cents' => 0])->assertUnprocessable();
        $this->putJson($url, ['limit_cents' => 1000])->assertOk();
        $this->putJson($url, ['limit_cents' => 500])->assertOk();
        $this->bill($this->demoSession(), 1.23);
        $this->localSession();
        $this->demoSession();
        $other = $this->member();
        $this->bill($this->demoSession(owner: $other), 19.99);
        for ($i = 0; $i < 2; $i++) {
            $this->getJson($dashboard)->assertOk()->assertJsonPath('data.monthly_budget.spent_cents', 373)
                ->assertJsonPath('data.monthly_budget.limit_cents', 500)->assertJsonPath('data.monthly_budget.missing', 1);
        }
        $this->travel(2)->minutes();
        $this->getJson($dashboard)->assertOk()->assertJsonPath('data.monthly_budget.spent_cents', 0)
            ->assertJsonPath('data.monthly_budget.limit_cents', 500)->assertJsonPath('data.monthly_budget.missing', 0);
        Sanctum::actingAs($other);
        $this->getJson($dashboard)->assertOk()->assertJsonPath('data.monthly_budget.limit_cents', null);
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

    private function localSession(?Member $owner = null, string $status = 'completed', ?float $cost = 2.5, ?float $net = null): \App\Models\ChargingSession {
        $station = DB::table('stations')->insertGetId(['name' => 'Local station', 'operator' => 'Local operator', 'address' => 'Test', 'picture' => '', 'latitude' => 3.1, 'longitude' => 101.6, 'operating_hours' => '24 hours', 'created_at' => now(), 'updated_at' => now()]);
        $charger = DB::table('chargers')->insertGetId(['station_id' => $station, 'connector_type' => 'Type 2', 'power_output' => 22, 'status' => 'available', 'fee' => 0.5, 'created_at' => now(), 'updated_at' => now()]);
        return \App\Models\ChargingSession::create(['member_id' => ($owner ?? $this->member)->id, 'charger_id' => $charger,
            'start_time' => '2026-10-30 01:00:00', 'end_time' => '2026-10-30 01:02:00', 'energy_consumed' => 1.25,
            'cost' => $cost, 'net_cost' => $net, 'status' => $status]);
    }
    public function test_combined_history_and_totals_include_each_source_once_without_changing_payments(): void {
        $local = $this->localSession(); $free = $this->localSession(net: 0);
        $demo = $this->demoSession(0.5, 90000); $this->bill($demo, 1.06);
        $pending = $this->demoSession(0.25, 10000); $legacy = $this->demoSession(0.1, 5000, snapshot: false);
        $this->demoSession(status: 'active'); $this->demoSession(status: 'failed'); $this->demoSession(owner: $this->member());
        $this->localSession(status: 'charging'); $this->localSession(owner: $this->member());
        $before = $local->fresh()->getRawOriginal();
        \Illuminate\Support\Facades\Http::fake();
        $response = $this->getJson('/api/mobile/charging/history')->assertOk()->assertJsonCount(5, 'data');
        $rows = collect($response->json('data'))->keyBy('id');
        $this->assertEquals(0, $rows['local:'.$free->id]['bill']['total']);
        $this->assertSame('Local operator', $rows['local:'.$local->id]['provider']);
        $this->assertTrue($rows['ocpi:'.$demo->id]['is_simulated']);
        $this->assertSame('pending', $rows['ocpi:'.$pending->id]['bill']['status']);
        $this->assertSame('unavailable', $rows['ocpi:'.$legacy->id]['bill']['status']);
        foreach (['private-test-token', 'pricing_snapshot', 'payload'] as $secret) $this->assertStringNotContainsString($secret, $response->getContent());
        $this->getJson('/api/mobile/charging/dashboard')->assertOk()->assertJsonPath('data.completed_sessions', 5)
            ->assertJsonPath('data.total_charging_seconds', 345)->assertJsonPath('data.total_energy_kwh', 3.35)
            ->assertJsonPath('data.total_cost', 3.56)->assertJsonPath('data.simulated_cost', 1.06)->assertJsonPath('data.simulated_sessions', 3)
            ->assertJsonPath('data.pending_bills', 1)->assertJsonPath('data.unavailable_bills', 1)->assertJsonPath('data.pending_payments', 3);
        $this->getJson('/api/mobile/charging/history')->assertJsonCount(5, 'data');
        $this->assertSame($before, $local->fresh()->getRawOriginal());
        $this->assertSame(3, \App\Models\ChargingSession::where('member_id', $this->member->id)->count());
        \Illuminate\Support\Facades\Http::assertNothingSent();
        $this->partner->update(['is_simulated' => false]);
        $this->getJson('/api/mobile/charging/history')->assertJsonCount(5, 'data');
        $this->getJson('/api/mobile/charging/dashboard')->assertJsonPath('data.simulated_sessions', 0)->assertJsonPath('data.total_cost', 3.56)
            ->assertJsonPath('data.pending_payments', 2);
    }
    public function test_mixed_cursor_pages_are_stable_and_do_not_duplicate_records(): void {
        $ids=[];
        for ($i=0; $i<25; $i++) { $s=$i%2 ? $this->localSession() : $this->demoSession(); $s->update(['created_at'=>now()->subDay()]); $ids[]=($i%2 ? 'local:' : 'ocpi:').$s->id; }
        $first=$this->getJson('/api/mobile/charging/history')->assertOk()->assertJsonCount(20,'data');
        $this->demoSession();
        $second=$this->getJson('/api/mobile/charging/history?cursor='.rawurlencode($first->json('next_cursor')))->assertOk()->assertJsonCount(5,'data')->assertJsonPath('next_cursor',null);
        $all=array_merge(array_column($first->json('data'),'id'),array_column($second->json('data'),'id'));
        $this->assertCount(25,array_unique($all)); $this->assertEqualsCanonicalizing($ids,$all);
    }
    public function test_details_and_dashboard_are_member_scoped_and_bad_inputs_are_rejected(): void {
        $local=$this->localSession(); $demo=$this->demoSession(); $other=$this->member();
        $foreignLocal=$this->localSession(owner:$other); $foreignDemo=$this->demoSession(owner:$other);
        $this->getJson('/api/mobile/charging/history/local/'.$local->id)->assertOk()->assertJsonPath('data.id','local:'.$local->id);
        $this->getJson('/api/mobile/charging/history/ocpi/'.$demo->id)->assertOk()->assertJsonPath('data.id','ocpi:'.$demo->id);
        $this->getJson('/api/mobile/charging/history/local/'.$foreignLocal->id)->assertNotFound();
        $this->getJson('/api/mobile/charging/history/ocpi/'.$foreignDemo->id)->assertNotFound();
        $this->getJson('/api/mobile/charging/history/local/bad')->assertNotFound();
        foreach (['broken',base64_encode('{}'),base64_encode(json_encode(['record_key'=>'local:1','sort_at'=>'bad','_pointsToNextItems'=>true]))] as $cursor)
            $this->getJson('/api/mobile/charging/history?cursor='.rawurlencode($cursor))->assertUnprocessable();
        Sanctum::actingAs(new \App\Models\Admin(['id'=>$this->member->id]));
        foreach (['dashboard','history','history/local/'.$local->id] as $route) $this->getJson('/api/mobile/charging/'.$route)->assertForbidden();
        app('auth')->forgetGuards();
        $this->getJson('/api/mobile/charging/history')->assertUnauthorized();
    }
    public function test_pending_payments_count_only_own_payable_bills_and_update_after_payment(): void {
        $local = $this->localSession();
        $this->localSession()->update(['payment_status' => 'paid']);
        $this->localSession(cost: null);
        $this->localSession(status: 'charging');
        $demo = $this->demoSession(); $this->bill($demo, 1.06);
        $paid = $this->demoSession(); $this->bill($paid, 2);
        OcpiChargeRecord::where('ocpi_charging_session_id', $paid->id)->update(['demo_paid_at' => now()]);
        $this->demoSession(); // This final bill is not ready to pay yet.
        $this->demoSession(snapshot: false);
        $other = $this->member();
        $this->localSession(owner: $other);
        $foreign = $this->demoSession(owner: $other); $this->bill($foreign, 3);
        $this->getJson('/api/mobile/charging/dashboard')->assertOk()->assertJsonPath('data.pending_payments', 2)
            ->assertJsonPath('data.completed_sessions', 7)->assertJsonPath('data.pending_bills', 1);
        $this->partner->update(['is_simulated' => false]);
        $this->getJson('/api/mobile/charging/dashboard')->assertJsonPath('data.pending_payments', 1);
        $this->partner->update(['is_simulated' => true]);
        $local->update(['payment_status' => 'paid']);
        $this->getJson('/api/mobile/charging/dashboard')->assertJsonPath('data.pending_payments', 1);
        OcpiChargeRecord::where('ocpi_charging_session_id', $demo->id)->update(['paid_at' => now()]);
        $this->getJson('/api/mobile/charging/dashboard')->assertJsonPath('data.pending_payments', 0)
            ->assertJsonPath('data.completed_sessions', 7);
    }

    public function test_unknown_and_free_costs_are_distinct_and_missing_readings_are_reported(): void {
        $this->getJson('/api/mobile/charging/dashboard')->assertJsonPath('data.total_cost',0)->assertJsonPath('data.completed_sessions',0)
            ->assertJsonPath('data.pending_payments',0);
        $local=$this->localSession(cost:null); $local->update(['energy_consumed'=>null]);
        $this->demoSession(snapshot:false);
        $this->getJson('/api/mobile/charging/dashboard')->assertOk()->assertJsonPath('data.total_cost',null)
            ->assertJsonPath('data.unavailable_bills',2)->assertJsonPath('data.incomplete_sessions',1);
        $local->update(['net_cost'=>0]);
        $this->getJson('/api/mobile/charging/dashboard')->assertJsonPath('data.total_cost',0)->assertJsonPath('data.billed_sessions',1);
    }
}
