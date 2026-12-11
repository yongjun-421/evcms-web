<?php

namespace Tests\Integration;

use App\Models\{Admin, Member, OcpiCatalogObject, OcpiPartner, Trip, Vehicle, VehicleBrand, VehicleModel};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\{Cache, DB, Http};
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SavedTripRouteTest extends TestCase
{
    use DatabaseTransactions;

    private Member $member;
    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('evcms_local', DB::connection()->getDatabaseName());
        config(['cache.default' => 'array', 'trip_routing.provider' => 'osrm', 'trip_routing.base_url' => 'https://router.project-osrm.org']);
        Cache::flush(); Http::preventStrayRequests();
        $this->member = $this->member();
        $brand = VehicleBrand::create(['name' => 'Saved route '.Str::uuid()]);
        $model = VehicleModel::create(['vehicle_brand_id' => $brand->id, 'name' => 'Test EV',
            'year' => 2026, 'connector_type' => 'Type 2', 'battery_capacity' => 40]);
        $this->vehicle = Vehicle::create(['member_id' => $this->member->id, 'model_id' => $model->id,
            'license_plate' => 'SAVED ROUTE', 'is_default' => true]);
        Sanctum::actingAs($this->member);
    }

    private function member(): Member
    {
        return Member::create(['full_name' => 'Saved route test', 'phone_no' => '', 'refer_code' => Str::random(8),
            'status' => 'active', 'email' => Str::uuid().'@example.test', 'password' => 'unused']);
    }

    private function trip(int $count = 2): Trip
    {
        $trip = Trip::create(['member_id' => $this->member->id, 'vehicles_id' => $this->vehicle->id,
            'start_battery_percent' => 0, 'end_battery_percent' => 25, 'estimated_cost' => null,
            'total_distance' => 99, 'driving_time' => 100]);
        // Insert out of order to verify sequence_order controls routing, not insertion order.
        foreach (array_reverse(range(1, $count)) as $index) $trip->waypoints()->create([
            'sequence_order' => $index, 'name' => 'Point '.$index,
            'latitude' => 3 + $index / 10, 'longitude' => 101 + $index / 10,
        ]);
        return $trip;
    }

    private function road(int $legs): array
    {
        return ['code' => 'Ok', 'routes' => [['geometry' => '_p~iF~ps|U_ulLnnqC_mqNvxq`@',
            'distance' => 1000 * $legs, 'duration' => 60 * $legs,
            'legs' => array_fill(0, $legs, ['distance' => 1000, 'duration' => 60, 'steps' => [
                ['distance'=>1000, 'duration'=>60, 'name'=>'Road', 'maneuver'=>['type'=>'depart','location'=>[101.1,3.1]]],
                ['distance'=>0, 'duration'=>0, 'name'=>'', 'maneuver'=>['type'=>'arrive','location'=>[101.2,3.2]]],
            ]])]]];
    }

    private function location(string $kind = 'locations'): OcpiCatalogObject
    {
        $partner = OcpiPartner::create(['name' => 'Saved charger provider', 'country_code' => 'MY',
            'party_id' => strtoupper(Str::random(3)), 'role' => 'CPO', 'status' => 'connected',
            'is_simulated' => true, 'allowed_origin' => 'http://127.0.0.1:9000']);
        return OcpiCatalogObject::create(['ocpi_partner_id' => $partner->id, 'kind' => $kind,
            'country_code' => 'MY', 'party_id' => $partner->party_id, 'external_id' => 'SAME-PROVIDER-ID',
            'payload' => [], 'present' => true, 'source_updated_at' => now()]);
    }

    private function station(): int
    {
        return DB::table('stations')->insertGetId(['name' => 'Saved local charger', 'operator' => 'Test',
            'address' => 'Test', 'picture' => '', 'latitude' => 3.2, 'longitude' => 101.2,
            'operating_hours' => '24 Hours', 'created_at' => now(), 'updated_at' => now()]);
    }

    private function point(int $sequence, array $reference = []): array
    {
        return ['name' => 'Point '.$sequence, 'latitude' => 3 + $sequence / 10,
            'longitude' => 101 + $sequence / 10, ...$reference];
    }

    private function saveData(array $points): array
    {
        return ['vehicles_id' => $this->vehicle->id, 'start_battery_percent' => 0, 'end_battery_percent' => 25,
            'estimated_cost' => null, 'total_distance' => 10, 'driving_time' => 15, 'waypoints' => $points];
    }

    public function test_saving_and_reopening_preserves_the_exact_ocpi_stop_and_destination(): void
    {
        // Providers may use identical external IDs. Save their distinct catalog identities.
        $stop = $this->location();
        $destination = $this->location();
        $legs = 1;
        Http::fake(function () use (&$legs) { return Http::response($this->road($legs)); });
        foreach ([2, 3] as $count) {
            $legs = $count - 1;
            $points = [$this->point(1)];
            if ($count === 3) $points[] = $this->point(2, ['ocpi_location_id' => $stop->id]);
            $points[] = $this->point($count, ['ocpi_location_id' => $destination->id]);
            $saved = $this->postJson('/api/mobile/trips', [...$this->saveData($points),'target_battery_percent'=>80])->assertOk();
            $id = $saved->json('data.id');
            $saved->assertJsonPath('data.waypoints.0.name', 'Point 1');
            $saved->assertJsonPath('data.waypoints.'.($count - 1).'.ocpi_location_id', $destination->id)
                ->assertJsonPath('data.waypoints.'.($count - 1).'.station_id', null);
            $reopened = $this->getJson('/api/mobile/trips/'.$id.'/route')->assertOk()
                ->assertJsonPath('target_soc',80)
                ->assertJsonPath('trip.destination.charger.source', 'ocpi')
                ->assertJsonPath('trip.destination.charger.id', $destination->id);
            if ($count === 3) {
                $reopened->assertJsonPath('trip.charger_stop.source', 'ocpi')
                    ->assertJsonPath('trip.charger_stop.location_id', $stop->id)
                    ->assertJsonPath('trip.charger_stop.station_id', null);
            } else $reopened->assertJsonPath('trip.charger_stop', null);
            $this->assertSame($count, Trip::findOrFail($id)->waypoints()->count());
        }
    }

    public function test_local_station_references_remain_separate_from_ocpi_locations(): void
    {
        $stop = $this->station();
        $destination = $this->station();
        $ocpi = $this->location();
        Http::fake(['*' => Http::response($this->road(2))]);
        foreach ([['local', 'local'], ['local', 'ocpi'], ['ocpi', 'local']] as [$stopSource, $endSource]) {
            $stopReference = $stopSource === 'local' ? ['station_id' => $stop] : ['ocpi_location_id' => $ocpi->id];
            $endReference = $endSource === 'local' ? ['station_id' => $destination] : ['ocpi_location_id' => $ocpi->id];
            $id = $this->postJson('/api/mobile/trips', $this->saveData([
                $this->point(1), $this->point(2, $stopReference), $this->point(3, $endReference),
            ]))->assertOk()->json('data.id');
            $this->getJson('/api/mobile/trips/'.$id.'/route')->assertOk()
                ->assertJsonPath('trip.destination.charger.source', $endSource)
                ->assertJsonPath('trip.destination.charger.id', $endSource === 'local' ? (string) $destination : $ocpi->id)
                ->assertJsonPath('trip.charger_stop.source', $stopSource)
                ->assertJsonPath('trip.charger_stop.station_id', $stopSource === 'local' ? $stop : null)
                ->assertJsonPath('trip.charger_stop.location_id', $stopSource === 'ocpi' ? $ocpi->id : null);
        }
    }

    public function test_invalid_or_ambiguous_charger_references_cannot_create_a_trip(): void
    {
        $location = $this->location();
        $tariff = $this->location('tariffs');
        $local = $this->station();
        $count = Trip::count();
        foreach ([
            ['ocpi_location_id' => 'not-a-uuid'],
            ['ocpi_location_id' => (string) Str::uuid()],
            ['ocpi_location_id' => $tariff->id],
            ['ocpi_location_id' => $location->id, 'station_id' => $local],
        ] as $reference) {
            $this->postJson('/api/mobile/trips', $this->saveData([$this->point(1), $this->point(2, $reference)]))
                ->assertUnprocessable()->assertJsonValidationErrors('waypoints.1.ocpi_location_id');
        }
        $this->assertSame($count, Trip::count());
        Http::assertNothingSent();
    }

    public function test_removed_locations_retain_the_saved_identity_instead_of_becoming_another_charger(): void
    {
        $location = $this->location();
        $id = $this->postJson('/api/mobile/trips', $this->saveData([
            $this->point(1), $this->point(2, ['ocpi_location_id' => $location->id]),
        ]))->assertOk()->json('data.id');
        $location->delete();
        Http::fake(['*' => Http::response($this->road(1))]);
        $this->getJson('/api/mobile/trips/'.$id.'/route')->assertOk()
            ->assertJsonPath('trip.destination.charger.source', 'ocpi')
            ->assertJsonPath('trip.destination.charger.id', $location->id);
    }

    public function test_separate_waypoint_endpoint_validates_and_persists_ocpi_identity(): void
    {
        $location = $this->location();
        $trip = $this->trip();
        $data = $this->point(3) + ['trip_id' => $trip->id, 'sequence_order' => 3, 'ocpi_location_id' => $location->id];
        $this->postJson('/api/mobile/trips/waypoints', $data)->assertOk()
            ->assertJsonPath('data.ocpi_location_id', $location->id);
        foreach ([['ocpi_location_id' => 'invalid'], ['station_id' => $this->station()]] as $invalid) {
            $this->postJson('/api/mobile/trips/waypoints', array_replace($data, $invalid))
                ->assertUnprocessable()->assertJsonValidationErrors('ocpi_location_id');
        }
        Sanctum::actingAs($this->member());
        $this->postJson('/api/mobile/trips/waypoints', $data)->assertUnprocessable()->assertJsonValidationErrors('trip_id');
        $this->assertSame(3, $trip->waypoints()->count());
    }

    public function test_direct_saved_route_refreshes_road_geometry_without_creating_or_changing_the_saved_trip(): void
    {
        $trip = $this->trip();
        $count = Trip::count();
        Http::fake(['*' => Http::response($this->road(1))]);
        $this->getJson('/api/mobile/trips/'.$trip->id.'/route')->assertOk()
            ->assertJsonPath('saved_trip_id', $trip->id)->assertJsonPath('vehicle_id', $this->vehicle->id)
            ->assertJsonPath('start_battery_percent', 0)->assertJsonPath('trip.origin.name', 'Point 1')
            ->assertJsonPath('trip.destination.name', 'Point 2')->assertJsonPath('trip.charger_stop', null)
            ->assertJsonPath('trip.total_distance_km', 1)->assertJsonPath('trip.arrival_soc', null)
            ->assertJsonPath('trip.guidance.duration_s',60)->assertJsonPath('trip.guidance.legs.0.steps.1.type','arrive');
        Http::assertSent(fn ($request) => str_contains($request->url(), '/101.100000,3.100000;101.200000,3.200000'));
        $this->assertSame($count, Trip::count());
        $this->assertEquals(99, $trip->fresh()->total_distance);
        $this->assertNull($trip->fresh()->estimated_cost);
    }

    public function test_saved_charging_stop_and_names_are_preserved_with_unknown_new_charging_estimates(): void
    {
        $trip = $this->trip(3);
        Http::fake(['*' => Http::response($this->road(2))]);
        $this->getJson('/api/mobile/trips/'.$trip->id.'/route')->assertOk()
            ->assertJsonPath('trip.charger_stop.name', 'Point 2')
            ->assertJsonPath('trip.charger_stop.lat', 3.2)->assertJsonPath('trip.destination.lat', 3.3)
            ->assertJsonPath('trip.charger_stop.kwh_est', null)->assertJsonPath('trip.charger_stop.cost_est', null);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/101.100000,3.100000;101.200000,3.200000;101.300000,3.300000'));
    }

    public function test_foreign_trips_admins_and_guests_cannot_request_saved_directions(): void
    {
        $trip = $this->trip();
        Sanctum::actingAs($this->member());
        $this->getJson('/api/mobile/trips/'.$trip->id.'/route')->assertNotFound();
        Sanctum::actingAs(new Admin(['id' => $this->member->id]));
        $this->getJson('/api/mobile/trips/'.$trip->id.'/route')->assertForbidden();
        auth()->forgetGuards();
        $this->getJson('/api/mobile/trips/'.$trip->id.'/route')->assertUnauthorized();
        Http::assertNothingSent();
    }

    public function test_incomplete_and_unsupported_legacy_journeys_do_not_silently_skip_stops(): void
    {
        foreach ([1, 4] as $count) {
            $trip = $this->trip($count);
            $this->getJson('/api/mobile/trips/'.$trip->id.'/route')->assertUnprocessable()->assertJsonValidationErrors('trip');
        }
        Http::assertNothingSent();
    }

    public function test_road_service_failure_does_not_return_a_fake_route(): void
    {
        $trip = $this->trip();
        Http::fake(['*' => Http::response(['code' => 'Ok', 'routes' => []])]);
        $this->getJson('/api/mobile/trips/'.$trip->id.'/route')->assertStatus(503)->assertJsonMissingPath('trip');
    }
}
