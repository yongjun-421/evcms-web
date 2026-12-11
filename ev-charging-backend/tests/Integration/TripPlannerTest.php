<?php

namespace Tests\Integration;

use App\Models\{Admin, Charger, Member, Vehicle, VehicleBrand, VehicleModel, OcpiPartner, OcpiCatalogObject};
use Carbon\Carbon;
use App\Services\Trip\TripChargerCatalog;
use App\Services\Ocpi\CatalogSync;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\{Cache, DB, Http};
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TripPlannerTest extends TestCase
{
    use DatabaseTransactions;

    private Member $member;
    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('evcms_local', DB::connection()->getDatabaseName());
        config(['cache.default' => 'array', 'trip_routing.provider' => 'osrm', 'trip_routing.base_url' => 'https://router.project-osrm.org']);
        Cache::flush();
        Http::preventStrayRequests();
        // Routing tests control catalog refreshes separately from OSRM responses.
        $this->mock(CatalogSync::class)->shouldReceive('sync')->andReturn(false)->byDefault();
        $this->member = Member::create(['full_name' => 'Trip test', 'phone_no' => '', 'refer_code' => Str::random(8),
            'status' => 'active', 'email' => Str::uuid().'@example.test', 'password' => 'unused']);
        $brand = VehicleBrand::create(['name' => 'Trip '.Str::uuid()]);
        $model = VehicleModel::create(['vehicle_brand_id' => $brand->id, 'name' => 'Trip EV', 'year' => 2026,
            'connector_type' => 'CHAdeMO', 'battery_capacity' => 40]);
        $this->vehicle = Vehicle::create(['member_id' => $this->member->id, 'model_id' => $model->id,
            'license_plate' => 'TRIP TEST', 'is_default' => true]);
        Sanctum::actingAs($this->member);
    }

    private function data(array $overrides = []): array
    {
        return array_replace(['vehicle_id' => $this->vehicle->id, 'start_lat' => 3.1, 'start_lng' => 101.6,
            'end_lat' => 3.3, 'end_lng' => 101.8, 'current_soc' => 80, 'target_soc' => 60,
            'battery_capacity_kwh' => 999], $overrides);
    }

    public function test_google_planning_and_reopening_use_fresh_traffic_without_saving_google_route_metrics(): void
    {
        config(['trip_routing.provider' => 'google', 'trip_routing.google_api_key' => 'google-test-key']);
        $location = fn ($lat, $lng) => ['latLng' => ['latitude' => $lat, 'longitude' => $lng]];
        $body = ['routes' => [['distanceMeters' => 10000, 'duration' => '1200s',
            'polyline' => ['encodedPolyline' => 'encoded-google-route'], 'legs' => [[
                'distanceMeters' => 10000, 'duration' => '1200s',
                'startLocation' => $location(3.1, 101.6), 'endLocation' => $location(3.3, 101.8),
                'steps' => [['distanceMeters' => 10000, 'staticDuration' => '600s',
                    'startLocation' => $location(3.1, 101.6),
                    'navigationInstruction' => ['maneuver' => 'DEPART', 'instructions' => 'Head north']]],
            ]]]]];
        $updated = $body; $updated['routes'][0]['duration'] = $updated['routes'][0]['legs'][0]['duration'] = '1500s';
        Http::fake(['*' => Http::sequence()->push($body)->push($updated)]);
        $this->postJson('/api/mobile/trips/recommendations', $this->data())->assertOk()
            ->assertJsonPath('trip.routing_provider', 'Google Routes')->assertJsonPath('trip.total_duration_min', 20)
            ->assertJsonPath('trip.guidance.duration_s', 1200);
        $saved = $this->postJson('/api/mobile/trips', [
            'vehicles_id' => $this->vehicle->id, 'start_battery_percent' => 80, 'end_battery_percent' => 60,
            'estimated_cost' => null, 'total_distance' => 10, 'driving_time' => 20,
            'waypoints' => [['name' => 'Start', 'latitude' => 3.1, 'longitude' => 101.6],
                ['name' => 'End', 'latitude' => 3.3, 'longitude' => 101.8]],
        ])->assertOk()->assertJsonPath('data.total_distance', null)->assertJsonPath('data.driving_time', null);
        $this->getJson('/api/mobile/trips/'.$saved->json('data.id').'/route')->assertOk()
            ->assertJsonPath('trip.routing_provider', 'Google Routes')->assertJsonPath('trip.total_duration_min', 25)
            ->assertJsonPath('trip.guidance.duration_s', 1500);
        Http::assertSentCount(2);
    }

    private function road(array $distances): array
    {
        return ['code' => 'Ok', 'routes' => [['geometry' => '_p~iF~ps|U_ulLnnqC_mqNvxq`@',
            'distance' => array_sum($distances), 'duration' => array_sum($distances) / 10,
            'legs' => array_map(fn ($d) => ['distance' => $d, 'duration' => $d / 10, 'steps' => [
                ['distance'=>$d, 'duration'=>$d/10, 'name'=>'Road', 'maneuver'=>['type'=>'depart','location'=>[101.6,3.1]]],
                ['distance'=>0, 'duration'=>0, 'name'=>'', 'maneuver'=>['type'=>'arrive','location'=>[101.8,3.3]]],
            ]], $distances)]]];
    }

    private function charger(): Charger
    {
        $station = DB::table('stations')->insertGetId(['name' => 'Trip test station', 'operator' => 'Test', 'address' => 'Test',
            'picture' => '', 'latitude' => 3.11, 'longitude' => 101.61, 'operating_hours' => '24 hours',
            'created_at' => now(), 'updated_at' => now()]);
        return Charger::create(['station_id' => $station, 'connector_type' => 'CHAdeMO', 'power_output' => 50,
            'status' => 'available', 'fee' => 0.5]);
    }

    public function test_direct_route_uses_the_owned_vehicle_capacity_and_cached_directions(): void
    {
        Http::fake(['*' => Http::response($this->road([10000]))]);
        $this->postJson('/api/mobile/trips/recommendations', $this->data())->assertOk()
            ->assertJsonPath('trip.charger_stop', null)->assertJsonPath('trip.driving_energy_kwh', 2)
            ->assertJsonPath('trip.arrival_soc', 75)->assertJsonPath('trip.total_distance_km', 10)
            ->assertJsonPath('trip.guidance.duration_s', 1000)->assertJsonPath('trip.guidance.legs.0.steps.1.type','arrive');
        $this->postJson('/api/mobile/trips/recommendations', $this->data())->assertOk();
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/101.600000,3.100000;101.800000,3.300000')
            && $r['geometries'] === 'polyline');
    }

    public function test_one_stop_checks_both_road_legs_and_calculates_added_energy(): void
    {
        $charger = $this->charger();
        Http::fake(['*' => Http::sequence()->push($this->road([80000]))->push($this->road([10000, 70000]))]);
        $this->postJson('/api/mobile/trips/recommendations', $this->data(['current_soc' => 25]))->assertOk()
            ->assertJsonPath('trip.charger_stop.station_id', $charger->station_id)
            ->assertJsonPath('trip.charger_stop.source', 'local')
            ->assertJsonPath('trip.charger_stop.kwh_est', 14)->assertJsonPath('trip.charger_stop.cost_est', 7)
            ->assertJsonPath('trip.charging_estimate.duration_minutes', 16.8)->assertJsonPath('trip.charging_estimate.cost', 7)
            ->assertJsonPath('trip.arrival_soc', 25);
        Http::assertSentCount(2);
    }

    public function test_an_unreachable_stop_is_rejected_using_driving_distance(): void
    {
        $this->charger();
        Http::fake(['*' => Http::sequence()->push($this->road([80000]))
            ->push($this->road([40000, 40000]))->push($this->road([40000, 40000]))->push($this->road([40000, 40000]))]);
        $response = $this->postJson('/api/mobile/trips/recommendations', $this->data(['current_soc' => 25]));
        $this->assertSame(422, $response->status(), $response->getContent());
        $response->assertJsonValidationErrors('route');
    }

    public function test_destination_charging_quotes_only_the_entered_current_to_target_battery_range(): void
    {
        $charger = $this->charger();
        Http::fake(['*' => Http::response($this->road([10000]))]);
        $counts = collect(['charging_sessions', 'ocpi_charging_sessions', 'ocpi_charge_records', 'wallet_top_ups', 'ocpi_reservations'])->mapWithKeys(fn ($table) => [$table => DB::table($table)->count()]);
        $response = $this->postJson('/api/mobile/trips/recommendations', $this->data([
            'current_soc' => 50, 'target_soc' => 80,
            'destination_charger' => ['source' => 'local', 'id' => (string) $charger->station_id],
        ]))->assertOk()->assertJsonPath('trip.charger_stop', null)
            ->assertJsonPath('trip.destination.lat', 3.11)->assertJsonPath('trip.destination.lng', 101.61)
            ->assertJsonPath('trip.arrival_soc', 45)->assertJsonPath('trip.charging_estimate.battery_capacity_kwh', 40)
            ->assertJsonPath('trip.charging_estimate.current_soc', 50)->assertJsonPath('trip.charging_estimate.target_soc', 80)
            ->assertJsonPath('trip.charging_estimate.energy_kwh', 12)->assertJsonPath('trip.charging_estimate.duration_minutes', 14.4)
            ->assertJsonPath('trip.charging_estimate.cost', 6)->assertJsonPath('trip.charging_estimate.stops.0.connector_id', (string) $charger->id);
        $this->assertEqualsWithDelta(16.67, $response->json('trip.total_duration_min'), 0.01);
        foreach ($counts as $table => $count) $this->assertSame($count, DB::table($table)->count(), 'Planning must not create '.$table);
        Http::assertSent(fn ($r) => str_contains($r->url(), ';101.610000,3.110000'));
    }

    public function test_nearby_charger_still_estimates_charging_without_a_road_loop_or_starting_a_session(): void
    {
        $charger = $this->charger();
        $this->postJson('/api/mobile/trips/recommendations', $this->data([
            'start_lat' => 3.11001, 'start_lng' => 101.61, 'current_soc' => 25, 'target_soc' => 80,
            'use_current_location' => true, 'destination_charger' => ['source' => 'local', 'id' => (string) $charger->station_id],
        ]))->assertOk()->assertJsonPath('arrivalOnly', true)->assertJsonPath('trip.polyline', '')
            ->assertJsonPath('trip.total_duration_min', 0)->assertJsonPath('trip.charging_estimate.energy_kwh', 22)
            ->assertJsonPath('trip.charging_estimate.duration_minutes', 26.4)->assertJsonPath('trip.charging_estimate.cost', 11);
        Http::assertNothingSent();
    }

    public function test_target_already_met_does_not_add_energy_time_or_a_session_fee(): void
    {
        $charger = $this->charger();
        Http::fake(['*' => Http::response($this->road([10000]))]);
        $this->postJson('/api/mobile/trips/recommendations', $this->data([
            'current_soc' => 80, 'target_soc' => 80,
            'destination_charger' => ['source' => 'local', 'id' => (string) $charger->station_id],
        ]))->assertOk()->assertJsonPath('trip.charging_estimate.energy_kwh', 0)
            ->assertJsonPath('trip.charging_estimate.duration_minutes', 0)->assertJsonPath('trip.charging_estimate.cost', 0);
    }

    public function test_50_to_80_quotes_30_percent_even_when_the_driving_distance_changes(): void
    {
        $charger = $this->charger();
        Http::fake(['*' => Http::sequence()->push($this->road([10000]))->push($this->road([20000]))]);
        foreach ([10000 => 45, 20000 => 40] as $distance => $arrival) {
            Cache::flush();
            $this->postJson('/api/mobile/trips/recommendations', $this->data([
                'current_soc' => 50, 'target_soc' => 80,
                'destination_charger' => ['source' => 'local', 'id' => (string) $charger->station_id],
            ]))->assertOk()->assertJsonPath('trip.arrival_soc', $arrival)
                ->assertJsonPath('trip.charging_estimate.stops.0.from_soc', 50)
                ->assertJsonPath('trip.charging_estimate.stops.0.target_soc', 80)
                ->assertJsonPath('trip.charging_estimate.energy_kwh', 12)
                ->assertJsonPath('trip.charging_estimate.duration_minutes', 14.4)
                ->assertJsonPath('trip.charging_estimate.cost', 6);
        }
    }

    public function test_unknown_power_cannot_become_a_free_or_instant_charging_estimate(): void
    {
        $charger = $this->charger(); $charger->update(['power_output' => 0]);
        Http::fake(['*' => Http::response($this->road([10000]))]);
        $this->postJson('/api/mobile/trips/recommendations', $this->data(['current_soc' => 50, 'target_soc' => 80,
            'destination_charger' => ['source' => 'local', 'id' => (string) $charger->station_id],
        ]))->assertOk()->assertJsonPath('trip.charging_estimate.energy_kwh', 12)
            ->assertJsonPath('trip.charging_estimate.duration_minutes', null)->assertJsonPath('trip.charging_estimate.cost', null);
    }

    public function test_legacy_automatic_selection_rejects_incompatible_or_unknown_chargers_before_requesting_directions(): void
    {
        $charger = $this->charger(); $charger->update(['connector_type' => 'Type 2']);
        foreach ([(string) $charger->station_id, '999999999'] as $id) {
            $this->postJson('/api/mobile/trips/recommendations', $this->data([
                'destination_charger' => ['source' => 'local', 'id' => $id],
            ]))->assertUnprocessable()->assertJsonValidationErrors('destination_charger');
        }
        Http::assertNothingSent();
    }

    public function test_the_selected_battery_range_is_quoted_once_at_the_destination_even_with_an_en_route_stop(): void
    {
        $stop = $this->charger(); $destination = $this->charger();
        DB::table('stations')->where('id', $destination->station_id)->update(['latitude' => 3.3, 'longitude' => 101.8]);
        $candidates = collect(app(TripChargerCatalog::class)->candidates('CHAdeMO', true));
        $this->mock(TripChargerCatalog::class, function ($mock) use ($stop, $destination, $candidates) {
            $mock->shouldReceive('candidates')->with('CHAdeMO', true)->once()
                ->andReturn([$candidates->firstWhere('id', 'local:'.$destination->id)]);
            $mock->shouldReceive('candidates')->with('CHAdeMO')->once()
                ->andReturn([$candidates->firstWhere('id', 'local:'.$stop->id)]);
        });
        Http::fake(['*' => Http::sequence()->push($this->road([80000]))->push($this->road([10000, 70000]))]);
        $this->postJson('/api/mobile/trips/recommendations', $this->data(['current_soc' => 25,
            'destination_charger' => ['source' => 'local', 'id' => (string) $destination->station_id],
        ]))->assertOk()->assertJsonCount(1, 'trip.charging_estimate.stops')
            ->assertJsonPath('trip.charging_estimate.excludes_en_route_charging', true)
            ->assertJsonPath('trip.charging_estimate.stops.0.location_id', (string) $destination->station_id)
            ->assertJsonPath('trip.charging_estimate.energy_kwh', 14)->assertJsonPath('trip.charging_estimate.duration_minutes', 16.8)
            ->assertJsonPath('trip.charging_estimate.cost', 7)->assertJsonPath('trip.arrival_soc', 25)
            ->assertJsonPath('trip.charging_estimate.stops.0.target_soc', 60);
    }

    public function test_partner_cost_uses_the_tariff_at_arrival_instead_of_departure(): void
    {
        $this->travelTo(Carbon::parse('2026-11-18 21:50', 'Asia/Kuala_Lumpur'));
        try {
            config(['ocpi.enabled' => true]);
            $this->vehicle->model->update(['connector_type' => 'Type 2']);
            $partner = OcpiPartner::create(['name' => 'Trip estimate provider', 'country_code' => 'MY', 'party_id' => 'TPE',
                'role' => 'CPO', 'status' => 'connected', 'is_simulated' => true, 'allowed_origin' => 'http://127.0.0.1:9000', 'catalog_synced_at' => now()]);
            $fixture = json_decode(file_get_contents(base_path('tools/ocpi-partner/catalog.json')), true);
            $location = null;
            foreach (['locations', 'tariffs'] as $kind) foreach ($fixture[$kind] as $payload) {
                $payload['party_id'] = 'TPE';
                $row = OcpiCatalogObject::create(['ocpi_partner_id' => $partner->id, 'kind' => $kind, 'external_id' => $payload['id'],
                    'country_code' => 'MY', 'party_id' => 'TPE', 'payload' => $payload, 'present' => true, 'source_updated_at' => now()]);
                if ($kind === 'locations' && $payload['id'] === 'DEMO-PARK') $location = $row;
            }
            // The quote uses 50% to 72.5% of a 40 kWh battery: 9 kWh, excluding driving.
            // Driving takes 16m40s, so all 9 kWh charge after 22:00 at MYR 0.30 + 6% tax.
            Http::fake(['*' => Http::response($this->road([10000]))]);
            $this->postJson('/api/mobile/trips/recommendations', $this->data(['current_soc' => 50, 'target_soc' => 72.5,
                'destination_charger' => ['source' => 'ocpi', 'id' => $location->id],
            ]))->assertOk()->assertJsonPath('trip.charging_estimate.energy_kwh', 9)
                ->assertJsonPath('trip.charging_estimate.duration_minutes', 24.54545)->assertJsonPath('trip.charging_estimate.cost', 2.86)
                ->assertJsonPath('trip.charging_estimate.stops.0.breakdown.subtotal', 2.7)
                ->assertJsonPath('trip.charging_estimate.stops.0.starts_at', '2026-11-18T14:06:40.000000Z');
            $partner->update(['catalog_synced_at' => now()->subMinutes(16)]);
            $this->postJson('/api/mobile/trips/recommendations', $this->data(['current_soc' => 50, 'target_soc' => 72.5,
                'destination_charger' => ['source' => 'ocpi', 'id' => $location->id],
            ]))->assertOk()->assertJsonPath('trip.charging_estimate.cost', null);
        } finally { $this->travelBack(); }
    }

    public function test_selected_local_connector_controls_its_exact_power_rate_and_duration(): void
    {
        $this->vehicle->model->update(['connector_type' => 'CCS2']);
        $dc = $this->charger(); $dc->update(['connector_type' => 'CCS2']);
        $ac = $this->charger(); $ac->update(['station_id' => $dc->station_id, 'connector_type' => 'Type 2', 'power_output' => 22, 'fee' => 0.4]);
        Http::fake(['*' => Http::response($this->road([10000]))]);
        $body = $this->data(['current_soc' => 50, 'target_soc' => 80,
            'destination_charger' => ['source' => 'local', 'id' => (string) $dc->station_id]]);
        $this->postJson('/api/mobile/trips/recommendations', [...$body, 'destination_connector_id' => (string) $dc->id, 'connector_standard' => 'CCS2'])
            ->assertOk()->assertJsonPath('trip.charging_estimate.cost', 6)->assertJsonPath('trip.charging_estimate.duration_minutes', 14.4)
            ->assertJsonPath('trip.charging_estimate.requested_standard', 'CCS2')->assertJsonPath('trip.charging_estimate.stops.0.connector_id', (string) $dc->id);
        $response = $this->postJson('/api/mobile/trips/recommendations', [...$body, 'destination_connector_id' => (string) $ac->id, 'connector_standard' => 'TYPE2'])
            ->assertOk()->assertJsonPath('trip.charging_estimate.cost', 4.8)->assertJsonPath('trip.charging_estimate.requested_standard', 'TYPE2')
            ->assertJsonPath('trip.charging_estimate.stops.0.connector_id', (string) $ac->id)->assertJsonPath('trip.charging_estimate.stops.0.power_kw', 22);
        $this->assertEqualsWithDelta(12 / 22 * 60, $response->json('trip.charging_estimate.duration_minutes'), 0.0001);
        $other = $this->charger(); $other->update(['station_id' => $dc->station_id, 'connector_type' => 'Type 1', 'power_output' => 7.4, 'fee' => 0.3]);
        $this->postJson('/api/mobile/trips/recommendations', [...$body, 'destination_connector_id' => (string) $other->id])
            ->assertUnprocessable()->assertJsonValidationErrors('destination_charger');
        $this->vehicle->model->update(['connector_type' => 'Type 2']);
        foreach ([['destination_connector_id' => (string) $dc->id, 'connector_standard' => 'CCS2'],
            ['destination_connector_id' => (string) $dc->id]] as $selection) {
            $this->postJson('/api/mobile/trips/recommendations', [...$body, ...$selection])->assertUnprocessable();
        }
        $this->postJson('/api/mobile/trips/recommendations', [...$body, 'destination_connector_id' => (string) $ac->id, 'connector_standard' => 'TYPE2'])
            ->assertOk()->assertJsonPath('trip.charging_estimate.cost', 4.8);
    }

    public function test_automatic_estimate_uses_owned_vehicle_type_and_prefers_it_before_a_compatible_alternative(): void
    {
        // Create the AC connector first so database order cannot choose it for a CCS2 vehicle.
        $ac = $this->charger(); $ac->update(['connector_type' => 'Type 2', 'power_output' => 22, 'fee' => 0.4]);
        $dc = $this->charger(); $dc->update(['station_id' => $ac->station_id, 'connector_type' => 'CCS2', 'power_output' => 50]);
        Http::fake(['*' => Http::response($this->road([10000]))]);
        $body = $this->data(['current_soc' => 50, 'target_soc' => 80,
            'destination_charger' => ['source' => 'local', 'id' => (string) $ac->station_id],
            'connector_type' => 'Type 2']); // Untrusted extra data cannot override the stored vehicle model.
        $this->vehicle->model->update(['connector_type' => 'CCS2']);
        $this->postJson('/api/mobile/trips/recommendations', $body)->assertOk()
            ->assertJsonPath('trip.charging_estimate.stops.0.connector_id', (string) $dc->id)
            ->assertJsonPath('trip.charging_estimate.stops.0.standard', 'CCS2')
            ->assertJsonPath('trip.charging_estimate.cost', 6)->assertJsonPath('trip.charging_estimate.duration_minutes', 14.4);
        $this->vehicle->model->update(['connector_type' => 'Type 2']);
        $response = $this->postJson('/api/mobile/trips/recommendations', $body)->assertOk()
            ->assertJsonPath('trip.charging_estimate.stops.0.connector_id', (string) $ac->id)
            ->assertJsonPath('trip.charging_estimate.cost', 4.8)->assertJsonPath('trip.charging_estimate.stops.0.power_kw', 22);
        $this->assertEqualsWithDelta(12 / 22 * 60, $response->json('trip.charging_estimate.duration_minutes'), 0.0001);
        $this->vehicle->model->update(['connector_type' => 'CHAdeMO']);
        $this->postJson('/api/mobile/trips/recommendations', $body)->assertUnprocessable()->assertJsonValidationErrors('destination_charger');
        $this->vehicle->model->update(['connector_type' => 'CCS2']); $dc->update(['connector_type' => 'CHAdeMO']);
        $this->postJson('/api/mobile/trips/recommendations', $body)->assertOk()
            ->assertJsonPath('trip.charging_estimate.stops.0.connector_id', (string) $ac->id);
    }

    public function test_foreign_missing_and_standard_mismatched_selected_connectors_cannot_be_substituted(): void
    {
        $this->vehicle->model->update(['connector_type' => 'CCS2']);
        $dc = $this->charger(); $dc->update(['connector_type' => 'CCS2']);
        $foreign = $this->charger(); $foreign->update(['connector_type' => 'CCS2']);
        $body = $this->data(['destination_charger' => ['source' => 'local', 'id' => (string) $dc->station_id]]);
        foreach ([['destination_connector_id' => (string) $foreign->id, 'connector_standard' => 'CCS2'],
            ['destination_connector_id' => (string) $dc->id, 'connector_standard' => 'TYPE2'],
            ['destination_connector_id' => (string) $dc->id, 'connector_standard' => 'CHADEMO'],
            ['destination_connector_id' => 'missing'], ['connector_standard' => 'unsupported']] as $selection) {
            $this->postJson('/api/mobile/trips/recommendations', [...$body, ...$selection])->assertUnprocessable();
        }
        $this->postJson('/api/mobile/trips/recommendations', $this->data(['destination_connector_id' => (string) $dc->id]))->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_selected_type_filters_intermediate_stops_instead_of_using_another_type(): void
    {
        $this->vehicle->model->update(['connector_type' => 'CCS2']);
        $dc = $this->charger(); $dc->update(['connector_type' => 'CCS2']);
        $ac = $this->charger(); $ac->update(['connector_type' => 'Type 2', 'power_output' => 22, 'fee' => 0.4]);
        $rows = collect(app(TripChargerCatalog::class)->candidates('CCS2'));
        $this->mock(TripChargerCatalog::class, function ($mock) use ($rows, $dc, $ac) {
            $mock->shouldReceive('compatibleStandards')->with('CCS2')->andReturn(['CCS2', 'TYPE2']);
            $mock->shouldReceive('candidates')->with('CCS2')->once()->andReturn([
                $rows->firstWhere('id', 'local:'.$dc->id), $rows->firstWhere('id', 'local:'.$ac->id)]);
        });
        Http::fake(['*' => Http::sequence()->push($this->road([80000]))->push($this->road([10000, 70000]))]);
        $this->postJson('/api/mobile/trips/recommendations', $this->data(['current_soc' => 25, 'connector_standard' => 'TYPE2']))
            ->assertOk()->assertJsonPath('trip.charger_stop.station_id', $ac->station_id)
            ->assertJsonPath('trip.charging_estimate.stops.0.connector_id', (string) $ac->id)->assertJsonPath('trip.charging_estimate.cost', 5.6);
    }

    public function test_selected_partner_ac_or_dc_connector_uses_its_own_tariff_including_time_and_tax(): void
    {
        $this->travelTo(Carbon::parse('2026-11-18T04:00:00Z'));
        try {
            config(['ocpi.enabled' => true]); $this->vehicle->model->update(['connector_type' => 'CCS2']);
            $partner = OcpiPartner::create(['name' => 'Connector choice provider', 'country_code' => 'MY', 'party_id' => 'TCC',
                'role' => 'CPO', 'status' => 'connected', 'is_simulated' => true, 'allowed_origin' => 'http://127.0.0.1:9000', 'catalog_synced_at' => now()]);
            $fixture = json_decode(file_get_contents(base_path('tools/ocpi-partner/catalog.json')), true); $location = null;
            foreach (['locations', 'tariffs'] as $kind) foreach ($fixture[$kind] as $payload) {
                $payload['party_id'] = 'TCC';
                $row = OcpiCatalogObject::create(['ocpi_partner_id' => $partner->id, 'kind' => $kind, 'external_id' => $payload['id'],
                    'country_code' => 'MY', 'party_id' => 'TCC', 'payload' => $payload, 'present' => true, 'source_updated_at' => now()]);
                if ($kind === 'locations' && $payload['id'] === 'DEMO-HUB') $location = $row;
            }
            $catalog = app(\App\Services\Ocpi\MobileCatalog::class);
            $body = $this->data(['current_soc' => 50, 'target_soc' => 100,
                'destination_charger' => ['source' => 'ocpi', 'id' => $location->id]]);
            Http::fake(['*' => Http::response($this->road([10000]))]);
            $this->postJson('/api/mobile/trips/recommendations', [...$body, 'connector_standard' => 'CCS2',
                'destination_connector_id' => $catalog->connectorKey($location, 'Bay-1', '1')])->assertOk()
                ->assertJsonPath('trip.charging_estimate.energy_kwh', 20)->assertJsonPath('trip.charging_estimate.cost', 11.66)
                ->assertJsonPath('trip.charging_estimate.duration_minutes', 24);
            $this->postJson('/api/mobile/trips/recommendations', [...$body, 'connector_standard' => 'TYPE2',
                'destination_connector_id' => $catalog->connectorKey($location, 'Bay-2', '1')])->assertOk()
                ->assertJsonPath('trip.charging_estimate.cost', 10.42)->assertJsonPath('trip.charging_estimate.duration_minutes', 54.54545)
                ->assertJsonPath('trip.charging_estimate.stops.0.breakdown.tax', 0.59);
            $this->vehicle->model->update(['connector_type' => 'Type 2']);
            foreach ([['connector_standard' => 'CCS2'], []] as $selection) {
                $this->postJson('/api/mobile/trips/recommendations', [...$body, ...$selection,
                    'destination_connector_id' => $catalog->connectorKey($location, 'Bay-1', '1')])->assertUnprocessable();
            }
        } finally { $this->travelBack(); }
    }

    public function test_unknown_tariffs_stay_unknown_when_the_recommended_trip_is_saved(): void
    {
        $this->mock(TripChargerCatalog::class)->shouldReceive('candidates')->once()->andReturn([[
            'source' => 'ocpi', 'station_id' => null, 'id' => 'external-connector', 'location_id' => 'partner-location', 'name' => 'Demo partner',
            'lat' => 3.11, 'lng' => 101.61, 'rates' => null, 'is_simulated' => true, 'stale' => false,
        ]]);
        Http::fake(['*' => Http::sequence()->push($this->road([80000]))->push($this->road([10000, 70000]))]);
        $this->postJson('/api/mobile/trips/recommendations', $this->data(['current_soc' => 25]))
            ->assertOk()->assertJsonPath('trip.charger_stop.cost_est', null)
            ->assertJsonPath('trip.charger_stop.location_id', 'partner-location')
            ->assertJsonPath('trip.charger_stop.id', 'external-connector');
        $id = $this->postJson('/api/mobile/trips', [
            'vehicles_id' => $this->vehicle->id, 'start_battery_percent' => 25, 'end_battery_percent' => 25,
            'estimated_cost' => null, 'total_distance' => 80, 'driving_time' => 133,
            'waypoints' => [
                ['name' => 'Start', 'latitude' => 3.1, 'longitude' => 101.6],
                ['name' => 'Demo partner', 'latitude' => 3.11, 'longitude' => 101.61],
                ['name' => 'End', 'latitude' => 3.3, 'longitude' => 101.8],
            ],
        ])->assertOk()->json('data.id');
        $this->assertDatabaseHas('trips', ['id' => $id, 'estimated_cost' => null]);
    }

    public function test_invalid_inputs_foreign_vehicles_and_admins_never_request_routing(): void
    {
        $other = Member::create(['full_name' => 'Other', 'phone_no' => '', 'refer_code' => Str::random(8),
            'status' => 'active', 'email' => Str::uuid().'@example.test', 'password' => 'unused']);
        Sanctum::actingAs($other);
        $this->postJson('/api/mobile/trips/recommendations', $this->data())->assertUnprocessable();
        Sanctum::actingAs($this->member);
        $this->postJson('/api/mobile/trips/recommendations', $this->data(['start_lat' => 91]))->assertUnprocessable();
        $this->postJson('/api/mobile/trips/recommendations', $this->data(['end_lat' => 3.1, 'end_lng' => 101.6]))->assertUnprocessable();
        Sanctum::actingAs(new Admin(['id' => $this->member->id]));
        $this->postJson('/api/mobile/trips/recommendations', $this->data())->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_broken_road_service_cannot_become_a_zero_distance_trip(): void
    {
        Http::fake(['*' => Http::response(['code' => 'Ok', 'routes' => []])]);
        $this->postJson('/api/mobile/trips/recommendations', $this->data())->assertStatus(503)->assertJsonMissingPath('trip');
    }
}
