<?php

namespace Tests\Integration;

use App\Models\{Member, Vehicle, VehicleBrand, VehicleModel, Bookmark, Trip, Waypoint, Admin, Charger, ChargingSession};
use App\Services\V1\PaymentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\{DB, Event};
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileLibraryTest extends TestCase
{
    use DatabaseTransactions;
    private Member $owner;
    private Member $other;
    private VehicleModel $model;
    private int $station;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('evcms_local', DB::connection()->getDatabaseName());
        $make = fn () => Member::create(['full_name' => 'Feature check', 'phone_no' => '', 'refer_code' => Str::random(8),
            'status' => 'active', 'email' => Str::uuid().'@example.test', 'password' => 'unused']);
        $this->owner = $make(); $this->other = $make();
        Sanctum::actingAs($this->owner);
        $brand = VehicleBrand::create(['name' => 'Test '.Str::uuid()]);
        $this->model = VehicleModel::create(['vehicle_brand_id' => $brand->id, 'name' => 'Test EV', 'year' => 2025,
            'connector_type' => 'Type 2', 'battery_capacity' => 60.5]);
        $this->station = DB::table('stations')->insertGetId(['name' => 'Test station', 'operator' => 'Test', 'address' => 'Test',
            'picture' => '', 'latitude' => 3.1, 'longitude' => 101.6, 'operating_hours' => '24 hours', 'created_at' => now(), 'updated_at' => now()]);
    }
    private function vehicleFor(?Member $owner = null, bool $default = false): Vehicle
    {
        return Vehicle::create(['member_id' => ($owner ?? $this->owner)->id, 'model_id' => $this->model->id,
            'license_plate' => 'TEST 123', 'is_default' => $default]);
    }
    private function tripData(?Vehicle $vehicle = null): array
    {
        return ['vehicles_id' => ($vehicle ?? $this->vehicleFor())->id, 'start_battery_percent' => 0, 'end_battery_percent' => 80,
            'estimated_cost' => 2, 'total_distance' => 10, 'driving_time' => 15, 'waypoints' => [
                ['name' => 'Start', 'station_id' => null, 'latitude' => 3.1234567, 'longitude' => 101.6],
                ['name' => 'Destination', 'station_id' => $this->station, 'latitude' => 3.2, 'longitude' => 101.7],
            ]];
    }

    private function charger(): Charger
    {
        return Charger::create([
            'station_id' => $this->station,
            'connector_type' => 'Type 2',
            'power_output' => 22,
            'status' => 'available',
            'fee' => 0.5,
        ]);
    }

    public function test_local_reserved_connector_counts_and_charging_permission_follow_the_booking_owner_and_window(): void
    {
        $charger = $this->charger(); $this->charger(); $this->charger();
        $vehicle = $this->vehicleFor();
        $date = now()->addDay()->toDateString();
        $booking = \App\Models\Reservation::create(['member_id'=>$this->owner->id, 'charger_id'=>$charger->id,
            'date'=>$date, 'start_time'=>'10:00:00', 'end_time'=>'11:00:00', 'status'=>'upcoming']);
        $this->postJson('/api/mobile/bookmarks', ['station_id'=>$this->station])->assertOk();
        $this->getJson('/api/mobile/bookmarks')->assertOk()->assertJsonPath('0.station.available_chargers_count', 2);
        $this->getJson('/api/mobile/stations/'.$this->station)->assertOk()
            ->assertJsonPath('available_chargers_count', 2)->assertJsonPath('chargers.0.availability', 'reserved')
            ->assertJsonPath('chargers.0.can_start', false)->assertJsonPath('chargers.0.booking.mine', true);
        $body = ['charger_id'=>$charger->id, 'vehicle_id'=>$vehicle->id, 'initial_soc'=>30, 'payment_method'=>'wallet'];
        $fix = fn () => ['latitude'=>3.1, 'longitude'=>101.6, 'accuracy'=>5, 'timestamp'=>now()->getTimestampMs()];
        $this->postJson('/api/mobile/charging-sessions/start', $body + ['driver_location'=>$fix()])->assertConflict();
        $this->travelTo(\Carbon\Carbon::parse($date.' 10:15:00'));
        $this->getJson('/api/mobile/chargers/'.$charger->id)->assertOk()->assertJsonPath('can_start', true);
        $this->getJson('/api/mobile/bookmarks')->assertOk()->assertJsonPath('0.station.available_chargers_count', 2);
        Sanctum::actingAs($this->other);
        $otherVehicle = $this->vehicleFor($this->other);
        $this->getJson('/api/mobile/chargers/'.$charger->id)->assertOk()->assertJsonPath('can_start', false)->assertJsonPath('booking.mine', false);
        $this->postJson('/api/mobile/charging-sessions/start', [...$body, 'vehicle_id'=>$otherVehicle->id, 'driver_location'=>$fix()])->assertConflict();
        Sanctum::actingAs($this->owner);
        $booking->update(['status'=>'cancelled']);
        $this->getJson('/api/mobile/bookmarks')->assertOk()->assertJsonPath('0.station.available_chargers_count', 3);
        $this->getJson('/api/mobile/chargers/'.$charger->id)->assertOk()->assertJsonPath('availability', 'available')->assertJsonPath('can_start', true);
        $booking->update(['status'=>'upcoming']);
        $this->travelTo(\Carbon\Carbon::parse($date.' 11:01:00'));
        $this->getJson('/api/mobile/bookmarks')->assertOk()->assertJsonPath('0.station.available_chargers_count', 3);
        $this->travelBack();
    }

    public function test_fictional_local_charger_can_start_show_progress_stop_and_prepare_payment_without_hardware(): void
    {
        config(['ocpi.enabled'=>true, 'ocpi.local_demo_charge_points'=>['TEST-LOCAL-DEMO-AC']]);
        $charger = $this->charger();
        $charger->update(['vendor'=>'FYP Local Charging Network', 'charge_point_id'=>'TEST-LOCAL-DEMO-AC']);
        $vehicle = $this->vehicleFor();
        \App\Models\Wallet::updateOrCreate(['member_id'=>$this->owner->id], ['balance'=>200, 'currency'=>'MYR', 'status'=>'active']);
        $this->owner->unsetRelation('wallet');
        $this->mock(\App\Services\Ocpp\OcppCommandService::class)->shouldNotReceive('sendRemoteStart')->shouldNotReceive('sendRemoteStop');
        $body = ['charger_id'=>$charger->id, 'vehicle_id'=>$vehicle->id, 'initial_soc'=>30, 'payment_method'=>'wallet',
            'driver_location'=>['latitude'=>3.1, 'longitude'=>101.6, 'accuracy'=>5, 'timestamp'=>now()->getTimestampMs()]];
        $id = $this->postJson('/api/mobile/charging-sessions/start', $body)->assertOk()->assertJsonPath('success', true)->json('data.id');
        $this->assertSame('occupied', $charger->fresh()->status);
        Sanctum::actingAs($this->other);
        $this->postJson('/api/mobile/charging-sessions/stop/'.$id, ['session_id'=>$id])->assertNotFound();
        Sanctum::actingAs($this->owner);
        $this->travel(10)->minutes();
        $active = $this->getJson('/api/mobile/charging-sessions/active')->assertOk()->json('data');
        $this->assertGreaterThan(30, (float)$active['charging_percentage']);
        $this->assertGreaterThan(0, (float)$active['energy_consumed']);
        $this->assertGreaterThan(0, (float)$active['cost']);
        $cost = (float)$active['cost'];
        $this->postJson('/api/mobile/charging-sessions/stop/'.$id, ['session_id'=>$id])->assertOk()->assertJsonPath('data.status','completed');
        $this->assertSame('available', $charger->fresh()->status);
        $this->getJson('/api/mobile/charging/history/local/'.$id)->assertOk()->assertJsonPath('data.is_simulated',true)->assertJsonPath('data.can_pay',true);
        $payment = $this->mock(PaymentService::class);
        $payment->shouldReceive('processPayment')->once()->andReturn(['gross_amount'=>$cost,'net_amount'=>$cost,'total_discount'=>0]);
        $this->postJson('/api/mobile/charging-sessions/finalize', ['session_id'=>$id])->assertOk();
        $this->getJson('/api/mobile/charging/history/local/'.$id)->assertOk()->assertJsonPath('data.payment_status','paid')->assertJsonPath('data.can_pay',false);
        config(['ocpi.enabled'=>false]);
        $this->assertFalse(app(\App\Services\LocalDemoCharging::class)->supports($charger->fresh()));
        $this->travelBack();
    }

    public function test_local_demo_stops_at_target_or_full_and_does_not_bill_extra_time_after_reaching_it(): void
    {
        config(['ocpi.enabled'=>true,'ocpi.local_demo_charge_points'=>['TEST-LOCAL-DEMO-AC']]);
        \App\Models\Wallet::updateOrCreate(['member_id'=>$this->owner->id],['balance'=>200,'currency'=>'MYR','status'=>'active']);
        $this->owner->unsetRelation('wallet');
        $charger=$this->charger();$charger->update(['vendor'=>'FYP Local Charging Network','charge_point_id'=>'TEST-LOCAL-DEMO-AC']);
        $vehicle=$this->vehicleFor();
        foreach ([[50,80],[98,100]] as [$initial,$target]) {
            $id=$this->postJson('/api/mobile/charging-sessions/start',['charger_id'=>$charger->id,'vehicle_id'=>$vehicle->id,
                'initial_soc'=>$initial,'target_soc'=>$target,'payment_method'=>'wallet',
                'driver_location'=>['latitude'=>3.1,'longitude'=>101.6,'accuracy'=>5,'timestamp'=>now()->getTimestampMs()]])->assertOk()->json('data.id');
            $session=\App\Models\ChargingSession::findOrFail($id);
            $this->travel(10)->hours();
            $this->artisan('demo:watch-charging',['--once'=>true])->assertExitCode(0);
            $done=$session->fresh();
            $this->assertSame('completed',$done->status);
            $this->assertEquals($target,$done->charging_percentage);
            $this->assertEqualsWithDelta(60.5*($target-$initial)/100,$done->energy_consumed,0.01);
            $this->assertTrue($done->end_time->lt(now()->subHour()));
            $this->assertSame('available',$charger->fresh()->status);
            $cost=$done->cost;
            $this->travel(1)->hours();
            $this->assertEquals($cost,app(\App\Services\LocalDemoCharging::class)->reading($done)->cost);
            $this->travelBack();
        }
    }

    public function test_local_charging_routes_require_session_and_vehicle_ownership(): void
    {
        $charger = $this->charger();
        $foreignVehicle = $this->vehicleFor($this->other);
        $data = ['charger_id' => $charger->id, 'vehicle_id' => $foreignVehicle->id];

        $this->postJson('/api/mobile/sessions/start', $data + ['start_battery_percent' => 30])
            ->assertUnprocessable()->assertJsonValidationErrors('vehicle_id');
        $this->postJson('/api/mobile/charging-sessions/start', $data + ['initial_soc' => 30, 'payment_method' => 'wallet'])
            ->assertUnprocessable()->assertJsonValidationErrors('vehicle_id');

        $this->mock(PaymentService::class)->shouldNotReceive('processPayment');
        Sanctum::actingAs($this->other);
        $id = $this->postJson('/api/mobile/sessions/start', $data + ['start_battery_percent' => 30])
            ->assertCreated()->json('data.id');
        $stopData = ['id' => $id, 'end_battery_percent' => 40, 'energy_consumed' => 5];

        Sanctum::actingAs($this->owner);
        $this->getJson("/api/mobile/sessions/{$id}")->assertNotFound();
        $this->putJson('/api/mobile/sessions/stop', $stopData)->assertNotFound();
        $this->postJson('/api/mobile/charging-sessions/finalize', ['session_id' => $id])->assertNotFound();
        $this->assertSame('ongoing', ChargingSession::findOrFail($id)->status);

        Sanctum::actingAs($this->other);
        $this->getJson("/api/mobile/sessions/{$id}")->assertOk()->assertJsonPath('id', $id);
        $this->putJson('/api/mobile/sessions/stop', $stopData)->assertOk()->assertJsonPath('data.status', 'completed');
        Sanctum::actingAs(new Admin(['id' => $this->other->id]));
        $this->getJson("/api/mobile/sessions/{$id}")->assertForbidden();
    }
    public function test_local_remote_start_requires_a_fresh_nearby_location_before_any_command_or_payment(): void
    {
        $charger = $this->charger(); $vehicle = $this->vehicleFor();
        $this->mock(\App\Services\Ocpp\OcppCommandService::class)->shouldNotReceive('sendRemoteStart');
        $this->mock(PaymentService::class)->shouldNotReceive('processPayment');
        $body = ['charger_id' => $charger->id, 'vehicle_id' => $vehicle->id, 'initial_soc' => 30, 'payment_method' => 'wallet'];
        $fix = ['latitude' => 3.1, 'longitude' => 101.6, 'accuracy' => 5, 'timestamp' => now()->getTimestampMs()];
        foreach ([null, [...$fix, 'latitude' => 3.2], [...$fix, 'accuracy' => 100], [...$fix, 'timestamp' => now()->subMinute()->getTimestampMs()]] as $bad) {
            $this->postJson('/api/mobile/charging-sessions/start', $body + ['driver_location' => $bad])->assertUnprocessable();
        }
        $this->assertSame(0, ChargingSession::where('charger_id', $charger->id)->count());
        // A valid nearby fix passes the location gate and reaches the normal balance check.
        $this->postJson('/api/mobile/charging-sessions/start', $body + ['driver_location' => $fix])->assertStatus(402);
    }

    public function test_local_checkout_only_processes_a_completed_session_once(): void
    {
        $charger = $this->charger();
        $session = ChargingSession::create([
            'member_id' => $this->owner->id,
            'charger_id' => $charger->id,
            'start_time' => now()->subMinutes(10),
            'status' => 'active',
            'cost' => 0,
        ]);
        $payment = $this->mock(PaymentService::class);
        $data = ['session_id' => $session->id];
        $this->postJson('/api/mobile/charging-sessions/finalize', $data)->assertConflict();

        $session->update(['status' => 'completed', 'end_time' => now(), 'cost' => 3.5]);
        $historyDetail = '/api/mobile/charging/history/local/'.$session->id;
        $this->getJson($historyDetail)->assertOk()->assertJsonPath('data.can_pay', true);
        $this->getJson('/api/mobile/charging/history')->assertOk()
            ->assertJsonPath('data.0.can_pay', true)->assertJsonPath('data.0.payment_status', 'unpaid');
        $this->getJson('/api/mobile/sessions/'.$session->id)->assertOk()->assertJsonPath('can_pay', true);
        $charger->update(['status' => 'occupied']);
        $payment->shouldReceive('processPayment')->once()->andReturn([
            'gross_amount' => 3.5,
            'net_amount' => 3.5,
            'total_discount' => 0,
        ]);

        $this->postJson('/api/mobile/charging-sessions/finalize', $data)->assertOk()->assertJsonPath('data.net_amount', 3.5);
        $this->postJson('/api/mobile/charging-sessions/finalize', $data)->assertBadRequest();
        $this->getJson($historyDetail)->assertOk()->assertJsonPath('data.can_pay', false);
        $this->getJson('/api/mobile/charging/history')->assertOk()
            ->assertJsonPath('data.0.can_pay', false)->assertJsonPath('data.0.payment_status', 'paid');
        $this->assertSame('paid', $session->fresh()->payment_status);
        $this->assertSame('occupied', $charger->fresh()->status);
    }

    public function test_vehicle_crud_and_default_selection_preserve_other_accounts_and_existing_default(): void
    {
        $first = $this->vehicleFor(default: true); $foreign = $this->vehicleFor($this->other, true);
        $this->getJson('/api/mobile/vehicle-brands')->assertOk();
        $this->getJson('/api/mobile/vehicle-models/'.$this->model->vehicle_brand_id)->assertOk()->assertJsonPath('data.0.id', $this->model->id);
        $new = $this->postJson('/api/mobile/addvehicle', ['model_id' => $this->model->id, 'license_plate' => 'NEW 123', 'is_default' => true])->assertOk()->json('data.id');
        $this->assertFalse((bool) $first->fresh()->is_default);
        $this->postJson('/api/mobile/vehicles/'.$foreign->id.'/set-default')->assertNotFound();
        $this->assertTrue((bool) Vehicle::findOrFail($new)->is_default);
        $this->assertTrue((bool) $foreign->fresh()->is_default);
        $this->putJson('/api/mobile/vehicles/'.$new, ['license_plate' => 'EDIT 123'])->assertOk();
        $this->assertTrue((bool) Vehicle::findOrFail($new)->is_default);
        $this->putJson('/api/mobile/vehicles/'.$foreign->id, ['license_plate' => 'INVALID'])->assertNotFound();
        $this->deleteJson('/api/mobile/vehicles/'.$foreign->id)->assertNotFound();
        $this->postJson('/api/mobile/vehicles/'.$first->id.'/set-default')->assertOk();
        $this->getJson('/api/mobile/vehicles')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.id', $first->id);
        $this->deleteJson('/api/mobile/vehicles/'.$new)->assertOk();
        $this->assertNull(Vehicle::find($new));
    }
    public function test_bookmarks_are_idempotent_validated_and_owned(): void
    {
        $first = $this->postJson('/api/mobile/bookmarks', ['station_id' => $this->station])->assertOk()->json('id');
        $this->postJson('/api/mobile/bookmarks', ['station_id' => $this->station])->assertOk()->assertJsonPath('id', $first);
        $foreign = Bookmark::create(['member_id' => $this->other->id, 'station_id' => $this->station]);
        $this->getJson('/api/mobile/bookmarks')->assertOk()->assertJsonCount(1);
        $this->getJson('/api/mobile/bookmarks/'.$this->owner->id.'/'.$this->station)->assertOk();
        $this->getJson('/api/mobile/bookmarks/'.$this->other->id.'/'.$this->station)->assertNotFound();
        $this->deleteJson('/api/mobile/bookmarks/'.$foreign->id)->assertNotFound();
        $this->postJson('/api/mobile/bookmarks', ['station_id' => 0])->assertUnprocessable();
        $this->deleteJson('/api/mobile/bookmarks/'.$first)->assertOk();
        $this->getJson('/api/mobile/bookmarks/'.$this->owner->id.'/'.$this->station)->assertNotFound();
        $this->assertNotNull($foreign->fresh());
    }
    public function test_trip_and_ordered_stops_save_together_and_invalid_input_creates_nothing(): void
    {
        $data = $this->tripData();
        $id = $this->postJson('/api/mobile/trips', $data)->assertOk()->assertJsonCount(2, 'data.waypoints')->json('data.id');
        $this->getJson('/api/mobile/trips')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.waypoints.0.name', 'Start');
        $this->assertEquals(3.1234567, Trip::findOrFail($id)->waypoints[0]->latitude);
        $data['waypoints'][1]['latitude'] = 95;
        $this->postJson('/api/mobile/trips', $data)->assertUnprocessable();
        $this->assertSame(1, Trip::where('member_id', $this->owner->id)->count());
        $this->deleteJson('/api/mobile/vehicles/'.$data['vehicles_id'])->assertStatus(409);
        $this->assertNotNull(Trip::find($id));
        $this->deleteJson('/api/mobile/trips/'.$id)->assertOk();
        $this->assertSame(0, Waypoint::where('trip_id', $id)->count());
        $this->deleteJson('/api/mobile/trips/'.$id)->assertNotFound();
    }
    public function test_trip_transaction_rolls_back_if_a_stop_cannot_be_saved(): void
    {
        $created = 0;
        Event::listen('eloquent.creating: '.Waypoint::class, function () use (&$created) {
            if (++$created === 2) throw new \RuntimeException('Test waypoint failure');
        });
        try {
            $this->postJson('/api/mobile/trips', $this->tripData())->assertStatus(500);
            $this->assertSame(0, Trip::where('member_id', $this->owner->id)->count());
            $this->assertSame(0, Waypoint::where('name', 'Start')->whereHas('trip', fn ($q) => $q->where('member_id', $this->owner->id))->count());
        } finally { Event::forget('eloquent.creating: '.Waypoint::class); }
    }
    public function test_foreign_vehicles_trips_and_waypoints_cannot_be_modified(): void
    {
        $foreign = $this->vehicleFor($this->other);
        $this->postJson('/api/mobile/trips', $this->tripData($foreign))->assertUnprocessable();
        Sanctum::actingAs($this->other);
        $trip = $this->postJson('/api/mobile/trips', $this->tripData($foreign))->assertOk()->json('data.id');
        Sanctum::actingAs($this->owner);
        $this->deleteJson('/api/mobile/trips/'.$trip)->assertNotFound();
        $point = ['trip_id' => $trip, 'station_id' => null, 'sequence_order' => 3, 'name' => 'Invalid', 'latitude' => 3, 'longitude' => 101];
        $this->postJson('/api/mobile/trips/waypoints', $point)->assertUnprocessable();
        $this->getJson('/api/mobile/trips')->assertJsonCount(0, 'data');
        $this->assertSame(2, Trip::findOrFail($trip)->waypoints()->count());
    }
    public function test_guest_and_admin_tokens_cannot_use_member_feature_routes(): void
    {
        Sanctum::actingAs(new Admin(['id' => $this->owner->id]));
        foreach (['vehicles', 'bookmarks', 'trips'] as $route) $this->getJson('/api/mobile/'.$route)->assertForbidden();
        app('auth')->forgetGuards();
        foreach (['vehicles', 'bookmarks', 'trips'] as $route) $this->getJson('/api/mobile/'.$route)->assertUnauthorized();
    }
}
