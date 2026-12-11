<?php
namespace Tests\Integration;

use App\Models\{Admin, Charger, Member, OcpiPartner, OcpiCatalogObject};
use App\Services\Ocpi\MobileCatalog;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\{DB, Http};
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChargingCostEstimateTest extends TestCase {
    use DatabaseTransactions;
    private OcpiPartner $partner;
    private array $locations = [], $tariffs = [];
    protected function setUp(): void {
        parent::setUp(); $this->assertSame('evcms_local', DB::connection()->getDatabaseName());
        $this->travelTo(Carbon::parse('2026-11-18T04:00:00Z'));
        config(['ocpi.enabled' => true]); Http::preventStrayRequests();
        $member = Member::create(['full_name' => 'Estimate test', 'phone_no' => '', 'refer_code' => Str::random(8), 'status' => 'active',
            'email' => Str::uuid().'@example.test', 'password' => 'unused']); Sanctum::actingAs($member);
        $this->partner = OcpiPartner::create(['name' => 'Estimate provider', 'country_code' => 'MY', 'party_id' => 'EST', 'role' => 'CPO',
            'status' => 'connected', 'is_simulated' => true, 'allowed_origin' => 'http://127.0.0.1:9000', 'catalog_synced_at' => now()]);
        $fixture = json_decode(file_get_contents(base_path('tools/ocpi-partner/catalog.json')), true);
        foreach (['locations', 'tariffs'] as $kind) foreach ($fixture[$kind] as $payload) {
            $payload['party_id'] = 'EST';
            $row = OcpiCatalogObject::create(['ocpi_partner_id' => $this->partner->id, 'kind' => $kind, 'external_id' => $payload['id'],
                'country_code' => 'MY', 'party_id' => 'EST', 'payload' => $payload, 'present' => true, 'source_updated_at' => now()]);
            if ($kind === 'locations') $this->locations[$payload['id']] = $row;
            else $this->tariffs[$payload['id']] = $row;
        }
    }
    protected function tearDown(): void { $this->travelBack(); parent::tearDown(); }
    private function body(string $location = 'DEMO-HUB', string $bay = 'Bay-1', string $mode = 'energy', string $value = '10'): array {
        $row = $this->locations[$location];
        return ['source' => 'ocpi', 'location_id' => $row->id, 'connector_id' => app(MobileCatalog::class)->connectorKey($row, $bay, '1'), 'mode' => $mode, 'value' => $value];
    }
    private function quote(array $body) { return $this->postJson('/api/mobile/charging/cost-estimate', $body); }
    private function catalogOptions(string $location = 'DEMO-HUB') { return $this->getJson('/api/mobile/charging/estimate-options/ocpi/'.$this->locations[$location]->id); }
    private function localCharger(float $fee = 0.38): Charger {
        $station = DB::table('stations')->insertGetId(['name' => 'Local estimate station', 'operator' => 'Local test', 'address' => 'Test',
            'picture' => '', 'latitude' => 3.1, 'longitude' => 101.6, 'operating_hours' => '24 Hours', 'created_at' => now(), 'updated_at' => now()]);
        return Charger::create(['station_id' => $station, 'connector_type' => 'Type 2', 'power_output' => 22, 'status' => 'available', 'fee' => $fee]);
    }
    public function test_options_preserve_exact_connector_identity_and_do_not_require_gps_or_a_free_charger(): void {
        $location = $this->locations['DEMO-HUB']; $payload = $location->payload;
        $payload['evses'][1]['status'] = 'CHARGING';
        $payload['evses'][2]['connectors'][0]['tariff_ids'] = ['MISSING-TARIFF'];
        $location->update(['payload' => $payload]);
        $body = $this->body('DEMO-HUB', 'Bay-2');
        $this->catalogOptions()->assertOk()->assertJsonPath('data.source', 'ocpi')->assertJsonPath('data.station', 'Charger A')
            ->assertJsonPath('data.connectors.1.id', $body['connector_id'])->assertJsonPath('data.connectors.1.can_estimate', true)
            ->assertJsonPath('data.connectors.1.availability', 'occupied')->assertJsonPath('data.connectors.2.can_estimate', false);
        $this->quote($body)->assertOk(); Http::assertNothingSent();
    }
    public function test_energy_and_duration_estimates_include_the_same_session_fee_and_tax_as_billing(): void {
        $this->quote($this->body())->assertOk()->assertJsonPath('data.is_estimate', true)
            ->assertJsonPath('data.estimated_energy_kwh', 10)->assertJsonPath('data.duration_minutes', 12)
            ->assertJsonPath('data.breakdown.subtotal', 6)->assertJsonPath('data.breakdown.tax', 0.36)->assertJsonPath('data.breakdown.total', 6.36);
        $this->quote($this->body(mode: 'duration', value: '30'))->assertOk()->assertJsonPath('data.estimated_energy_kwh', 25)
            ->assertJsonPath('data.breakdown.total', 14.31);
    }
    public function test_ac_time_charges_and_billing_increments_are_included(): void {
        $this->quote($this->body('DEMO-HUB', 'Bay-2', 'duration', '60'))->assertOk()
            ->assertJsonPath('data.estimated_energy_kwh', 22)->assertJsonPath('data.breakdown.total', 11.45);
        $this->quote($this->body('DEMO-HUB', 'Bay-2', 'duration', '0.01'))->assertOk()
            ->assertJsonPath('data.estimated_energy_kwh', 0.003667)->assertJsonPath('data.breakdown.total', 0.03);
    }
    public function test_estimates_split_energy_at_daytime_and_overnight_rate_boundaries(): void {
        foreach (['2026-11-18 21:30', '2026-11-19 05:30'] as $time) {
            $this->travelTo(Carbon::parse($time, 'Asia/Kuala_Lumpur')); $this->partner->update(['catalog_synced_at' => now()]);
            $this->quote($this->body('DEMO-PARK', 'Bay-1', 'duration', '60'))->assertOk()
                ->assertJsonPath('data.estimated_energy_kwh', 22)->assertJsonPath('data.breakdown.subtotal', 8.25)
                ->assertJsonPath('data.breakdown.tax', 0.5)->assertJsonPath('data.breakdown.total', 8.75)->assertJsonCount(2, 'data.breakdown.lines');
        }
    }
    public function test_an_estimate_ending_at_a_boundary_does_not_apply_the_next_rate(): void {
        $this->travelTo(Carbon::parse('2026-11-18 21:30', 'Asia/Kuala_Lumpur')); $this->partner->update(['catalog_synced_at' => now()]);
        $this->quote($this->body('DEMO-PARK', 'Bay-1', 'duration', '30'))->assertOk()
            ->assertJsonPath('data.breakdown.total', 5.25)->assertJsonCount(1, 'data.breakdown.lines');
    }
    public function test_local_rates_use_the_local_energy_fee_and_preserve_valid_free_charging(): void {
        $charger = $this->localCharger();
        $body = ['source' => 'local', 'location_id' => (string) $charger->station_id, 'connector_id' => (string) $charger->id, 'mode' => 'energy', 'value' => '10.55'];
        $this->getJson('/api/mobile/charging/estimate-options/local/'.$charger->station_id)->assertOk()
            ->assertJsonPath('data.connectors.0.id', (string) $charger->id)->assertJsonPath('data.connectors.0.can_estimate', true);
        $this->quote($body)->assertOk()->assertJsonPath('data.breakdown.total', 4.01)->assertJsonPath('data.breakdown.tax', 0);
        $charger->update(['fee' => 0]); $this->quote($body)->assertOk()->assertJsonPath('data.breakdown.total', 0);
        $other = $this->localCharger(); $body['connector_id'] = (string) $other->id; $this->quote($body)->assertUnprocessable();
    }
    public function test_invalid_inputs_and_foreign_connector_ids_are_rejected_before_calculation(): void {
        $base = $this->body();
        foreach (['0', '-1', '10001', '1.234', 'NaN'] as $value) $this->quote([...$base, 'value' => $value])->assertUnprocessable();
        $this->quote([...$base, 'connector_id' => $this->body('DEMO-PARK')['connector_id']])->assertUnprocessable();
        $this->quote([...$base, 'mode' => 'other'])->assertUnprocessable();
        $this->quote([...$base, 'source' => 'other'])->assertUnprocessable();
        $this->quote([...$base, 'location_id' => 'not-a-uuid'])->assertNotFound();
    }
    public function test_stale_catalog_missing_tariffs_and_unknown_power_do_not_produce_free_estimates(): void {
        $this->partner->update(['catalog_synced_at' => now()->subMinutes(16)]);
        $this->catalogOptions()->assertOk()->assertJsonPath('data.connectors.0.can_estimate', false); $this->quote($this->body())->assertConflict();
        $this->partner->update(['catalog_synced_at' => now()]);
        $this->tariffs['DC-STANDARD']->update(['present' => false]); $this->quote($this->body())->assertConflict();
        $this->tariffs['DC-STANDARD']->update(['present' => true]);
        $location = $this->locations['DEMO-HUB']; $payload = $location->payload; unset($payload['evses'][0]['connectors'][0]['max_electric_power']); $location->update(['payload' => $payload]);
        $this->catalogOptions()->assertJsonPath('data.connectors.0.power_kw', null)->assertJsonPath('data.connectors.0.can_estimate', false);
        $this->quote($this->body())->assertConflict();
    }
    public function test_unsupported_expired_or_incomplete_tariffs_fail_without_fabricated_totals(): void {
        $tariff = $this->tariffs['DC-STANDARD']; $original = $tariff->payload;
        foreach (['currency' => 'USD', 'max_price' => ['incl_vat' => 1], 'elements.0.price_components.0.price' => -1,
            'end_date_time' => '2026-11-18T04:00:00Z', 'elements.0.restrictions' => ['day_of_week' => ['MONDAY']]] as $key => $bad) {
            $payload = $original; data_set($payload, $key, $bad); $tariff->update(['payload' => $payload]);
            $this->quote($this->body())->assertConflict();
        }
        $payload = $original; $payload['elements'][0]['restrictions'] = ['start_time' => '00:00'];
        $tariff->update(['payload' => $payload]); $this->quote($this->body())->assertConflict();
        $payload = $original; $payload['elements'] = [['price_components' => $original['elements'][0]['price_components'],
            'restrictions' => ['start_time' => '22:00', 'end_time' => '06:00']]];
        $tariff->update(['payload' => $payload]); $this->quote($this->body())->assertConflict();
    }
    public function test_cost_estimation_never_creates_sessions_reservations_bills_or_payments(): void {
        $tables = ['ocpi_charging_sessions', 'charging_sessions', 'ocpi_charge_records', 'wallets', 'wallet_transactions', 'payments', 'reservations', 'ocpi_reservations', 'wallet_top_ups'];
        $before = []; foreach ($tables as $table) $before[$table] = DB::table($table)->count();
        $this->catalogOptions()->assertOk(); $this->quote($this->body())->assertOk();
        foreach ($tables as $table) $this->assertSame($before[$table], DB::table($table)->count(), $table.' was changed by an estimate');
        Http::assertNothingSent();
    }
    public function test_non_members_and_removed_locations_cannot_use_estimates(): void {
        $location = $this->locations['DEMO-HUB']; $payload = $location->payload; $payload['publish'] = false; $location->update(['payload' => $payload]);
        $this->catalogOptions()->assertNotFound(); $this->quote($this->body())->assertNotFound();
        Sanctum::actingAs(new Admin()); $this->quote($this->body())->assertForbidden(); $this->catalogOptions()->assertForbidden();
    }
}
