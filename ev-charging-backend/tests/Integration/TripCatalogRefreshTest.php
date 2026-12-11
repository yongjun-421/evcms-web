<?php

namespace Tests\Integration;

use App\Models\{Member, Vehicle, VehicleBrand, VehicleModel, OcpiPartner, OcpiCatalogObject};
use App\Services\Ocpi\{CatalogSync, MobileCatalog};
use App\Services\Trip\TripCatalogRefresh;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\{Cache, DB, Http};
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TripCatalogRefreshTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('evcms_local', DB::connection()->getDatabaseName());
        $this->travelTo(Carbon::parse('2026-11-18T04:00:00Z'));
        config(['ocpi.enabled' => true, 'cache.default' => 'array', 'trip_routing.provider' => 'osrm', 'trip_routing.base_url' => 'https://router.project-osrm.org']);
        Cache::flush(); Http::preventStrayRequests();
        // Tests control only their own stale partners, without contacting a running provider.
        OcpiPartner::where('is_simulated', true)->where('role', 'CPO')->where('status', 'connected')
            ->update(['catalog_synced_at' => now(), 'catalog_error' => null]);
    }

    protected function tearDown(): void { $this->travelBack(); parent::tearDown(); }

    private function fixture(string $party = 'RFA'): array
    {
        $partner = OcpiPartner::create(['name' => 'Trip refresh provider', 'country_code' => 'MY', 'party_id' => $party,
            'role' => 'CPO', 'status' => 'connected', 'is_simulated' => true, 'allowed_origin' => 'http://127.0.0.1:9000',
            'catalog_synced_at' => now()->subMinutes(16)]);
        $fixture = json_decode(file_get_contents(base_path('tools/ocpi-partner/catalog.json')), true);
        $rows = [];
        foreach (['locations', 'tariffs'] as $kind) foreach ($fixture[$kind] as $payload) {
            $payload['party_id'] = $party;
            $rows[$payload['id']] = OcpiCatalogObject::create(['ocpi_partner_id' => $partner->id, 'kind' => $kind,
                'external_id' => $payload['id'], 'country_code' => 'MY', 'party_id' => $party, 'payload' => $payload,
                'present' => true, 'source_updated_at' => now()]);
        }
        return [$partner, $rows];
    }

    private function destination(OcpiCatalogObject $row): array
    {
        return ['destination_charger' => ['source' => 'ocpi', 'id' => $row->id]];
    }

    public function test_stale_destination_refreshes_only_its_partner_and_reuses_fresh_prices(): void
    {
        [$partner, $rows] = $this->fixture(); $this->fixture('RFB');
        $this->mock(CatalogSync::class)->shouldReceive('sync')->once()->withArgs(fn ($p) => $p->id === $partner->id)
            ->andReturnUsing(function ($p) { $p->update(['catalog_synced_at' => now(), 'catalog_error' => null]); return true; });
        $refresh = app(TripCatalogRefresh::class);
        $refresh->forTrip($this->destination($rows['DEMO-HUB']));
        $refresh->forTrip($this->destination($rows['DEMO-HUB']));
        $this->assertFalse(app(MobileCatalog::class)->freshness($partner->fresh())['stale']);
        Http::assertNothingSent();
    }

    public function test_local_missing_and_hidden_destinations_do_not_refresh_other_partners(): void
    {
        [, $rows] = $this->fixture();
        $this->mock(CatalogSync::class)->shouldNotReceive('sync');
        $refresh = app(TripCatalogRefresh::class);
        $refresh->forTrip(['destination_charger' => ['source' => 'local', 'id' => '1']]);
        $refresh->forTrip(['destination_charger' => ['source' => 'ocpi', 'id' => 'invalid']]);
        $refresh->forTrip(['destination_charger' => ['source' => 'ocpi', 'id' => (string) Str::uuid()]]);
        $rows['DEMO-HUB']->update(['present' => false]);
        $refresh->forTrip($this->destination($rows['DEMO-HUB']));
        Http::assertNothingSent();
    }

    public function test_address_only_trips_refresh_stale_connected_simulated_cpos_for_possible_stops(): void
    {
        [$stale] = $this->fixture(); [$fresh] = $this->fixture('RFB'); $fresh->update(['catalog_synced_at' => now()]);
        [$inactive] = $this->fixture('RFC'); $inactive->update(['status' => 'disconnected']);
        [$emsp] = $this->fixture('RFD'); $emsp->update(['role' => 'EMSP']);
        [$real] = $this->fixture('RFE'); $real->update(['is_simulated' => false]);
        $this->mock(CatalogSync::class)->shouldReceive('sync')->once()->withArgs(fn ($p) => $p->id === $stale->id)->andReturn(false);
        app(TripCatalogRefresh::class)->forTrip([]);
        Http::assertNothingSent();
    }

    private function requestData(OcpiCatalogObject $location): array
    {
        $member = Member::create(['full_name' => 'Trip refresh test', 'phone_no' => '', 'refer_code' => Str::random(8),
            'status' => 'active', 'email' => Str::uuid().'@example.test', 'password' => 'unused']);
        $brand = VehicleBrand::create(['name' => 'Refresh '.Str::uuid()]);
        $model = VehicleModel::create(['vehicle_brand_id' => $brand->id, 'name' => 'Refresh EV', 'year' => 2026,
            'connector_type' => 'CCS2', 'battery_capacity' => 40]);
        $vehicle = Vehicle::create(['member_id' => $member->id, 'model_id' => $model->id, 'license_plate' => 'REFRESH TEST', 'is_default' => true]);
        Sanctum::actingAs($member);
        Http::fake(['https://router.project-osrm.org/*' => Http::response(['code' => 'Ok', 'routes' => [[
            'geometry' => '_p~iF~ps|U_ulLnnqC_mqNvxq`@', 'distance' => 10000, 'duration' => 1000,
            'legs' => [['distance' => 10000, 'duration' => 1000, 'steps' => [
                ['distance' => 10000, 'duration' => 1000, 'name' => 'Road', 'maneuver' => ['type' => 'depart', 'location' => [101.6, 3.1]]],
                ['distance' => 0, 'duration' => 0, 'name' => '', 'maneuver' => ['type' => 'arrive', 'location' => [101.61, 3.11]]],
            ]]],
        ]]])]);
        return [...$this->destination($location), 'vehicle_id' => $vehicle->id,
            'start_lat' => 3.1, 'start_lng' => 101.6, 'end_lat' => 3.11, 'end_lng' => 101.61, 'current_soc' => 50, 'target_soc' => 100];
    }

    public function test_plan_trip_refreshes_before_matching_and_quotes_the_new_tariff_without_creating_a_session(): void
    {
        [$partner, $rows] = $this->fixture();
        $this->mock(CatalogSync::class)->shouldReceive('sync')->once()->withArgs(fn ($p) => $p->id === $partner->id)
            ->andReturnUsing(function ($p) use ($rows) {
                $payload = $rows['DC-STANDARD']->payload; $payload['elements'][0]['price_components'][0]['price'] = 1;
                $rows['DC-STANDARD']->update(['payload' => $payload]);
                $p->update(['catalog_synced_at' => now(), 'catalog_error' => null]); return true;
            });
        $counts = collect(['ocpi_charging_sessions', 'ocpi_charge_records', 'wallet_top_ups', 'ocpi_reservations'])
            ->mapWithKeys(fn ($table) => [$table => DB::table($table)->count()]);
        $this->postJson('/api/mobile/trips/recommendations', $this->requestData($rows['DEMO-HUB']))->assertOk()
            ->assertJsonPath('trip.charging_estimate.energy_kwh', 20)->assertJsonPath('trip.charging_estimate.cost', 22.26)
            ->assertJsonPath('trip.charging_estimate.duration_minutes', 24)
            ->assertJsonPath('trip.charging_estimate.stops.0.unavailable_reason', null);
        foreach ($counts as $table => $count) $this->assertSame($count, DB::table($table)->count());
    }

    public function test_failed_refresh_keeps_the_route_and_explains_why_the_price_is_unavailable(): void
    {
        [$partner, $rows] = $this->fixture();
        $this->mock(CatalogSync::class)->shouldReceive('sync')->once()->withArgs(fn ($p) => $p->id === $partner->id)
            ->andReturnUsing(function ($p) { $p->update(['catalog_error' => 'Latest refresh failed.']); return false; });
        $response = $this->postJson('/api/mobile/trips/recommendations', $this->requestData($rows['DEMO-HUB']))->assertOk()
            ->assertJsonPath('trip.charging_estimate.cost', null)->assertJsonPath('trip.charging_estimate.duration_minutes', 24);
        $this->assertStringContainsString('could not be refreshed', $response->json('trip.charging_estimate.stops.0.unavailable_reason'));
    }

    public function test_a_failed_destination_refresh_is_not_repeated_while_refreshing_possible_stops(): void
    {
        [$partner, $rows] = $this->fixture();
        $this->mock(CatalogSync::class)->shouldReceive('sync')->once()->withArgs(fn ($p) => $p->id === $partner->id)->andReturn(false);
        $refresh = app(TripCatalogRefresh::class);
        $refresh->forTrip($this->destination($rows['DEMO-HUB']));
        $refresh->forTrip([]);
        Http::assertNothingSent();
    }
}
