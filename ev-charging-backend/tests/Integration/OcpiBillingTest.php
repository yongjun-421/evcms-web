<?php
namespace Tests\Integration;
use App\Models\{Member, OcpiPartner, OcpiCatalogObject, OcpiChargingSession, OcpiChargeRecord};
use App\Services\Ocpi\{ChargeRecords, DemoBilling};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\{DB, Http};
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OcpiBillingTest extends TestCase {
    use DatabaseTransactions;
    private OcpiChargingSession $session;
    private array $cdr;
    protected function setUp(): void {
        parent::setUp();
        $this->assertSame('evcms_local', DB::connection()->getDatabaseName());
        config(['ocpi.enabled' => true]);
        $m = Member::create(['full_name' => 'Billing Test', 'phone_no' => '', 'refer_code' => Str::random(8), 'status' => 'active', 'email' => Str::uuid().'@example.test', 'password' => 'unused']);
        Sanctum::actingAs($m);
        $p = OcpiPartner::create(['name' => 'Billing test provider', 'country_code' => 'MY', 'party_id' => 'BIL', 'role' => 'CPO',
            'status' => 'connected', 'is_simulated' => true, 'allowed_origin' => 'http://127.0.0.1:9000', 'outgoing_token' => 'billing-test-token',
            'endpoints' => [['identifier' => 'cdrs', 'role' => 'SENDER', 'url' => 'http://127.0.0.1:9000/ocpi/2.2.1/cdrs']]]);
        $catalog = json_decode(file_get_contents(base_path('tools/ocpi-partner/catalog.json')), true);
        $l = $catalog['locations'][0]; $l['party_id'] = 'BIL'; $e = $l['evses'][0]; $c = $e['connectors'][0];
        $t = $catalog['tariffs'][0]; $t['party_id'] = 'BIL';
        $location = OcpiCatalogObject::create(['ocpi_partner_id' => $p->id, 'kind' => 'locations', 'country_code' => 'MY', 'party_id' => 'BIL',
            'external_id' => $l['id'], 'payload' => $l, 'present' => true, 'source_updated_at' => $l['last_updated']]);
        $start = '2026-10-29T01:00:00Z'; $end = '2026-10-29T02:00:00Z';
        $token = ['country_code' => 'MY', 'party_id' => 'FYP', 'uid' => 'billing-member-token', 'type' => 'APP_USER', 'contract_id' => 'MY-FYP-billing'];
        $this->session = OcpiChargingSession::create(['member_id' => $m->id, 'ocpi_partner_id' => $p->id, 'location_id' => $location->id,
            'evse_uid' => $e['uid'], 'connector_id' => $c['id'], 'evse_key' => hash('sha256', Str::uuid()), 'token_uid' => $token['uid'],
            'snapshot' => ['station' => $l['name'], 'provider' => $p->name, 'connector' => 'CCS2', 'power_kw' => 50],
            'pricing_snapshot' => ['location' => $l, 'evse' => $e, 'connector' => $c, 'tariffs' => [$t]],
            'status' => 'completed', 'external_session_id' => 'provider-session', 'command_id' => Str::uuid(), 'command_type' => 'STOP_SESSION',
            'payload' => ['kwh' => 10, 'start_date_time' => $start, 'end_date_time' => $end, 'cdr_token' => $token]]);
        $this->cdr = ['id' => 'provider-cdr', 'session_id' => 'provider-session', 'country_code' => 'MY', 'party_id' => 'BIL', 'currency' => 'MYR',
            'cdr_token' => $token, 'authorization_reference' => $this->session->id, 'auth_method' => 'COMMAND',
            'start_date_time' => $start, 'end_date_time' => $end, 'last_updated' => $end,
            'cdr_location' => ['id' => $l['id'], 'name' => $l['name'], 'address' => $l['address'], 'city' => $l['city'], 'country' => $l['country'],
                'coordinates' => $l['coordinates'], 'evse_uid' => $e['uid'], 'evse_id' => $e['evse_id'], 'connector_id' => $c['id'],
                'connector_standard' => $c['standard'], 'connector_format' => $c['format'], 'connector_power_type' => $c['power_type']],
            'tariffs' => [$t], 'charging_periods' => [['start_date_time' => $start, 'tariff_id' => $t['id'], 'dimensions' => [['type' => 'ENERGY', 'volume' => 10], ['type' => 'TIME', 'volume' => 1]]]],
            'total_cost' => ['excl_vat' => 6, 'incl_vat' => 6.36], 'total_energy' => 10, 'total_time' => 1];
        $this->fake([$this->cdr]);
    }
    private function fake(array $items, ?string $link = null): void {
        Http::swap(new Factory()); Http::preventStrayRequests();
        Http::fake(['*' => Http::response(['status_code' => 1000, 'timestamp' => now()->toIso8601String(), 'data' => $items], 200,
            ['X-Total-Count' => (string) count($items), 'X-Limit' => '100', ...($link ? ['Link' => '<'.$link.'>; rel="next"'] : [])])]);
    }
    private function url(): string { return '/api/mobile/roaming/sessions/'.$this->session->id.'/bill'; }
    public function test_final_bill_is_verified_saved_and_available_without_the_provider(): void {
        $r = $this->getJson($this->url())->assertOk()->assertJsonPath('status', 'ready')->assertJsonPath('data.total', 6.36)->assertJsonCount(2, 'data.lines');
        $this->assertStringNotContainsString('billing-member-token', $r->getContent());
        $this->assertSame(1, OcpiChargeRecord::where('ocpi_charging_session_id', $this->session->id)->count());
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Token '.base64_encode('billing-test-token')));
        $this->fake([]);
        $this->getJson($this->url())->assertJsonPath('data.total', 6.36); Http::assertNothingSent();
    }
    public function test_wallet_payment_requires_the_owners_verified_bill_and_is_safe_to_retry(): void {
        $paymentUrl = $this->url().'/payment';
        $body = ['record_id' => 'provider-cdr', 'payment_method' => 'wallet'];
        $this->postJson($paymentUrl, $body)->assertConflict();
        $this->getJson($this->url())->assertOk()->assertJsonPath('data.demo_paid_at', null);
        $this->getJson('/api/mobile/charging/history')->assertOk()->assertJsonPath('data.0.payment_status', 'unpaid');
        $this->fake([]);
        $paymentsBefore = DB::table('payments')->count();
        \App\Models\Wallet::updateOrCreate(['member_id' => $this->session->member_id], ['balance' => '20.00', 'currency' => 'MYR', 'status' => 'active']);
        $paidAt = $this->postJson($paymentUrl, $body)->assertOk()
            ->assertJsonPath('data.total', 6.36)->assertJsonPath('data.payment.method', 'wallet')->json('data.payment.paid_at');
        $this->assertNotEmpty($paidAt);
        $this->postJson($paymentUrl, $body)->assertOk()->assertJsonPath('data.payment.paid_at', $paidAt);
        $this->getJson($this->url())->assertOk()->assertJsonPath('data.payment.paid_at', $paidAt);
        $this->getJson('/api/mobile/charging/history')->assertOk()->assertJsonPath('data.0.payment_status', 'paid');
        $this->assertSame($paymentsBefore + 1, DB::table('payments')->count());
        $this->assertSame('13.64', \App\Models\Wallet::where('member_id', $this->session->member_id)->value('balance'));
        Http::assertNothingSent();

        $this->session->partner->update(['is_simulated' => false]);
        $this->postJson($paymentUrl, $body)->assertNotFound();
        $this->session->partner->update(['is_simulated' => true]);
        $other = Member::create(['full_name' => 'Other', 'phone_no' => '', 'refer_code' => Str::random(8), 'status' => 'active', 'email' => Str::uuid().'@example.test', 'password' => 'unused']);
        Sanctum::actingAs($other);
        $this->postJson($paymentUrl, $body)->assertNotFound();
    }
    public function test_duplicate_is_idempotent_and_modified_record_cannot_replace_it(): void {
        $service = app(ChargeRecords::class); $r = $service->accept($this->session, $this->cdr);
        $this->assertSame($r->id, $service->accept($this->session, $this->cdr)->id);
        $changed = $this->cdr; $changed['id'] = 'replacement';
        try { $service->accept($this->session, $changed); $this->fail('Changed record was accepted'); } catch (\RuntimeException $e) { $this->assertStringContainsString('Invalid', $e->getMessage()); }
        $this->assertSame('provider-cdr', $r->fresh()->external_id);
    }
    public function test_identity_tariff_and_total_mismatches_never_produce_a_bill(): void {
        foreach (['party_id' => 'OTH', 'session_id' => 'other', 'authorization_reference' => 'other', 'cdr_token.uid' => 'other',
            'cdr_location.connector_id' => 'other', 'total_energy' => 11, 'total_cost.incl_vat' => 0, 'total_time' => 2,
            'tariffs.0.elements.0.price_components.0.price' => 0.1, 'charging_periods.0.dimensions.0.volume' => 11,
            'total_parking_time' => 1, 'start_date_time' => '2026-10-29T00:00:00Z'] as $key => $value) {
            $d = $this->cdr; data_set($d, $key, $value); $this->fake([$d]);
            $this->getJson($this->url())->assertOk()->assertJsonPath('status', 'unavailable')->assertJsonPath('data', null);
        }
        $this->assertFalse(OcpiChargeRecord::where('ocpi_charging_session_id', $this->session->id)->exists());
    }
    public function test_missing_cdr_can_be_retried_but_old_sessions_do_not_use_current_prices(): void {
        $this->fake([]); $this->getJson($this->url())->assertJsonPath('status', 'pending')->assertJsonPath('data', null);
        $this->fake([$this->cdr]); $this->getJson($this->url())->assertJsonPath('status', 'ready');
        OcpiChargeRecord::where('ocpi_charging_session_id', $this->session->id)->delete();
        $this->session->update(['pricing_snapshot' => null]); $this->fake([]);
        $this->getJson($this->url())->assertJsonPath('status', 'unavailable'); Http::assertNothingSent();
    }
    public function test_other_accounts_cannot_read_bill_and_foreign_pagination_is_rejected(): void {
        $this->fake([$this->cdr], 'http://127.0.0.1:8000/private');
        $this->getJson($this->url())->assertJsonPath('status', 'unavailable'); Http::assertSentCount(1);
        $other = Member::create(['full_name' => 'Other', 'phone_no' => '', 'refer_code' => Str::random(8), 'status' => 'active', 'email' => Str::uuid().'@example.test', 'password' => 'unused']);
        Sanctum::actingAs($other); $this->fake([]);
        $this->getJson($this->url())->assertNotFound(); Http::assertNothingSent();
    }
    public function test_changing_catalog_after_start_does_not_change_the_bill(): void {
        $l = $this->session->location; $payload = $l->payload; $payload['evses'][0]['connectors'][0]['tariff_ids'] = ['changed']; $l->update(['payload' => $payload]);
        $this->getJson($this->url())->assertJsonPath('status', 'ready')->assertJsonPath('data.total', 6.36);
    }
    public function test_day_night_prices_and_session_step_rounding(): void {
        $catalog = json_decode(file_get_contents(base_path('tools/ocpi-partner/catalog.json')), true);
        $tariff = collect($catalog['tariffs'])->firstWhere('id', 'AC-OFFPEAK');
        $period = fn ($start, $kwh) => ['start_date_time' => $start, 'tariff_id' => $tariff['id'], 'dimensions' => [['type' => 'ENERGY', 'volume' => $kwh], ['type' => 'TIME', 'volume' => 0.5]]];
        $periods = [$period('2026-10-29T21:30:00Z', 5), $period('2026-10-29T22:00:00Z', 5)];
        $b = app(DemoBilling::class)->calculate($tariff, 'Asia/Kuala_Lumpur', $periods, '2026-10-29T22:30:00Z');
        $this->assertEquals(3.98, $b['total']); $this->assertEquals(3.75, $b['subtotal']);
        foreach ($tariff['elements'] as &$e) $e['price_components'][0]['step_size'] = 600;
        $periods = [$period('2026-10-29T21:30:00Z', 0.35), $period('2026-10-29T22:00:00Z', 0.35)];
        $b = app(DemoBilling::class)->calculate($tariff, 'Asia/Kuala_Lumpur', $periods, '2026-10-29T22:30:00Z');
        $this->assertEquals(0.35, $b['lines'][0]['billed_quantity']); $this->assertEquals(0.85, $b['lines'][1]['billed_quantity']);
    }
    public function test_period_crossing_a_price_boundary_is_rejected(): void {
        $catalog = json_decode(file_get_contents(base_path('tools/ocpi-partner/catalog.json')), true);
        $t = collect($catalog['tariffs'])->firstWhere('id', 'AC-OFFPEAK');
        $period = ['start_date_time' => '2026-10-29T21:30:00Z', 'tariff_id' => $t['id'], 'dimensions' => [['type' => 'ENERGY', 'volume' => 10], ['type' => 'TIME', 'volume' => 1]]];
        $this->expectException(\RuntimeException::class);
        app(DemoBilling::class)->calculate($t, 'Asia/Kuala_Lumpur', [$period], '2026-10-29T22:30:00Z');
    }
}
