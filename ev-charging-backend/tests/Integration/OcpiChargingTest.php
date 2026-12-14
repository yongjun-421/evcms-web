<?php
namespace Tests\Integration;

use App\Models\{Member, Vehicle, VehicleModel, VehicleBrand, OcpiPartner, OcpiCatalogObject, OcpiChargingSession};
use App\Services\Ocpi\{ChargingFlow, MobileCatalog};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\{DB, Http};
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OcpiChargingTest extends TestCase {
    use DatabaseTransactions;
    private Member $member;
    private OcpiPartner $partner;
    private OcpiCatalogObject $location;
    private Vehicle $vehicle;
    protected function setUp(): void {
        parent::setUp();
        $this->assertSame('evcms_local', DB::connection()->getDatabaseName());
        config(['ocpi.enabled' => true]);
        $this->member = Member::create(['full_name' => 'Demo Test', 'phone_no' => '', 'refer_code' => Str::random(8), 'status' => 'active', 'email' => Str::uuid().'@example.test', 'password' => 'unused-test-hash']);
        Sanctum::actingAs($this->member);
        $brand = VehicleBrand::create(['name' => 'Session test '.Str::uuid()]);
        $model = VehicleModel::create(['vehicle_brand_id' => $brand->id, 'name' => 'Test EV', 'year' => 2026,
            'connector_type' => 'Type 2', 'battery_capacity' => 60]);
        $this->vehicle = Vehicle::create(['member_id' => $this->member->id, 'model_id' => $model->id, 'license_plate' => 'TEST 123', 'is_default' => true]);
        $this->partner = OcpiPartner::create(['name' => 'Test network', 'country_code' => 'MY', 'party_id' => 'TST', 'role' => 'CPO',
            'status' => 'connected', 'is_simulated' => true, 'catalog_synced_at' => now(), 'allowed_origin' => 'http://127.0.0.1:9000',
            'incoming_token' => 'test-incoming', 'incoming_token_hash' => hash('sha256', 'test-incoming'), 'outgoing_token' => 'test-outgoing',
            'endpoints' => [ ['identifier' => 'commands', 'role' => 'RECEIVER', 'url' => 'http://127.0.0.1:9000/ocpi/2.2.1/commands'],
                ['identifier' => 'sessions', 'role' => 'SENDER', 'url' => 'http://127.0.0.1:9000/ocpi/2.2.1/sessions'] ]]);
        $catalog = json_decode(file_get_contents(base_path('tools/ocpi-partner/catalog.json')), true);
        foreach (['locations', 'tariffs'] as $kind) foreach ($catalog[$kind] as $data) {
            $data['party_id'] = 'TST';
            $row = OcpiCatalogObject::create(['ocpi_partner_id' => $this->partner->id, 'kind' => $kind, 'country_code' => 'MY', 'party_id' => 'TST',
                'external_id' => $data['id'], 'payload' => $data, 'present' => true, 'source_updated_at' => $data['last_updated']]);
            if ($kind === 'locations' && $data['id'] === 'DEMO-PARK') $this->location = $row;
        }
        $this->fake();
    }
    private function fake(array $sessions = [], string $command = 'ACCEPTED', bool $offline = false, ?string $link = null): void {
        Http::swap(new Factory()); Http::preventStrayRequests();
        Http::fake(function ($r) use ($sessions, $command, $offline, $link) {
            if (str_ends_with($r->url(), '/simulation/charging-targets')) return Http::response(['status_code'=>1000, 'data'=>['configured'=>true]]);
            if ($offline) return Http::response([], 503);
            $headers = ['X-Total-Count' => (string) count($sessions), 'X-Limit' => '100'];
            if ($link) $headers['Link'] = '<'.$link.'>; rel="next"';
            return Http::response(['status_code' => 1000, 'timestamp' => now()->toIso8601String(),
                'data' => $r->method() === 'POST' ? ['result' => $command, 'timeout' => 30] : $sessions], 200, $headers);
        });
    }
    private function start(array $extra = []): OcpiChargingSession {
        $key = app(MobileCatalog::class)->location($this->location)['connectors'][0]['id'];
        $r = $this->postJson('/api/mobile/roaming/sessions', ['location_id' => $this->location->id, 'connector_id' => $key, 'vehicle_id' => $this->vehicle->id, 'driver_location' => $this->driverLocation(), ...$extra])->assertStatus(202);
        return OcpiChargingSession::findOrFail($r->json('data.id'));
    }
    public function test_simulated_rfid_checks_card_before_starting_and_preserves_target(): void {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $endpoint = '/api/mobile/roaming/rfid/sessions';
        $body = ['location_id' => $this->location->id, 'connector_id' => app(MobileCatalog::class)->location($this->location)['connectors'][0]['id'],
            'vehicle_id' => $this->vehicle->id, 'driver_location' => $this->driverLocation(), 'initial_soc' => 79, 'target_soc' => 80];
        foreach ([[], ['card_uid' => 'DEMO-BLOCKED-'.$this->member->id], ['card_uid' => 'DEMO-UNKNOWN'],
            ['card_uid' => 'DEMO-ACTIVE-foreign']] as $tap) {
            $this->postJson($endpoint, $body + $tap)->assertUnprocessable();
        }
        Http::assertNothingSent();
        $this->assertSame(0, OcpiChargingSession::where('member_id', $this->member->id)->count());
        $body['card_uid'] = 'DEMO-ACTIVE-'.$this->member->id;
        $start = $this->postJson($endpoint, $body)->assertStatus(202);
        $session = OcpiChargingSession::findOrFail($start->json('data.id'));
        $this->assertSame('simulated_rfid', $session->snapshot['start_method']);
        $this->assertEquals(80, $session->snapshot['battery_simulation']['target_percent']);
        $this->postJson($endpoint, $body)->assertConflict();
        Http::assertSentCount(2);
    }
    public function test_queue_handoff_expiry_rfid_and_duplicate_joins(): void {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $url = '/api/mobile/roaming/queue';
        $session = $this->start();
        $first = $this->member->replicate(['email','refer_code']);
        $first->email = Str::uuid().'@example.test';
        $first->refer_code = Str::random(8);
        $first->save();
        $second = $first->replicate(['email','refer_code']);
        $second->email = Str::uuid().'@example.test';
        $second->refer_code = Str::random(8);
        $second->save();
        $key = app(MobileCatalog::class)->location($this->location)['connectors'][0]['id'];
        $bay = ['location_id' => $this->location->id, 'connector_id' => $key];
        $this->postJson($url, $bay)->assertConflict();
        Sanctum::actingAs($first);
        $status = fn () => app(MobileCatalog::class)->location($this->location)['connectors'][0];
        $this->assertTrue($status()['queue_open']);
        $this->assertFalse($status()['charging_mine']);
        $this->assertSame(0, $status()['waiting_count']);
        $ticket = $this->postJson($url, $bay)->assertOk()->assertJsonPath('data.position', 1)->json('data.id');
        $this->postJson($url, $bay)->assertOk()->assertJsonPath('data.id', $ticket)->assertJsonPath('data.count', 1);
        Sanctum::actingAs($second);
        $next = $this->postJson($url, $bay)->assertOk()->assertJsonPath('data.position', 2)->json('data.id');
        $this->assertSame(2, $status()['waiting_count']);
        $this->assertFalse($status()['turn_active']);
        $this->deleteJson($url.'/'.$ticket)->assertOk()->assertJsonPath('data.position', 2);
        $this->deleteJson($url.'/'.$next)->assertOk()->assertJsonPath('data', null);
        $this->postJson($url, $bay)->assertOk()->assertJsonPath('data.position', 2);
        $this->fake([$this->payload($session, 'COMPLETED')]);
        $queue = app(\App\Services\Ocpi\ChargingQueue::class);
        $queue->reconcileWaitingBays();
        $this->assertNotNull(DB::table('charging_waitlist')->find($ticket)->expires_at);
        $this->assertTrue($status()['turn_active']);
        $this->assertFalse($status()['turn_mine']);
        $this->assertSame(1, $status()['waiting_count']);
        $this->getJson($url)->assertOk()->assertJsonPath('data.expires_at', null);
        $vehicle = Vehicle::create(['member_id' => $second->id, 'model_id' => $this->vehicle->model_id,
            'license_plate' => 'QUEUE 123', 'is_default' => true]);
        $start = $bay + ['vehicle_id' => $vehicle->id, 'driver_location' => $this->driverLocation(), 'card_uid' => 'DEMO-ACTIVE-'.$second->id];
        $this->postJson('/api/mobile/roaming/rfid/sessions', $start)->assertConflict();
        Sanctum::actingAs($first);
        $this->assertNotNull($this->getJson($url)->assertOk()->json('data.expires_at'));
        $this->travel(121)->seconds();
        $queue->reconcileWaitingBays();
        $this->assertNull(DB::table('charging_waitlist')->find($ticket));
        $this->getJson($url)->assertOk()->assertJsonPath('data', null)
            ->assertJsonPath('missed.ticket_id', $ticket)->assertJsonPath('missed.passed_on', true);
        $this->deleteJson($url.'/missed/'.$ticket)->assertNoContent();
        $this->getJson($url)->assertOk()->assertJsonPath('missed', null);
        Sanctum::actingAs($second);
        $turn = $this->getJson($url)->assertOk()->assertJsonPath('data.position', 1)->assertJsonPath('data.count', 1)
            ->assertJsonPath('missed', null)->json('data');
        $this->assertSame(120, strtotime($turn['expires_at']) - strtotime($turn['server_time']));
        $start['driver_location'] = $this->driverLocation();
        $this->postJson('/api/mobile/roaming/rfid/sessions', $start + ['queue_ticket_id' => $ticket])->assertConflict();
        $start['queue_ticket_id'] = $turn['id'];
        $start['driver_location'] = $this->driverLocation();
        $this->postJson('/api/mobile/roaming/rfid/sessions', $start)->assertStatus(202);
        $this->getJson($url)->assertOk()->assertJsonPath('data', null);
    }
    private function driverLocation(): array {
        return ['latitude' => (float) $this->location->payload['coordinates']['latitude'],
            'longitude' => (float) $this->location->payload['coordinates']['longitude'], 'accuracy' => 5, 'timestamp' => now()->getTimestampMs()];
    }
    public function test_only_a_recent_accurate_position_near_the_selected_charger_can_start(): void {
        // Exercise every location boundary without exhausting the independent command rate limit.
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $key = app(MobileCatalog::class)->location($this->location)['connectors'][0]['id'];
        $body = ['location_id' => $this->location->id, 'connector_id' => $key, 'vehicle_id' => $this->vehicle->id];
        $fix = $this->driverLocation();
        $outside = $fix; $outside['latitude'] += rad2deg(100.5 / 6371000);
        foreach ([null, [], $outside, [...$fix, 'latitude' => 0], [...$fix, 'accuracy' => 51],
            [...$fix, 'timestamp' => now()->subSeconds(16)->getTimestampMs()],
            [...$fix, 'timestamp' => now()->addSeconds(6)->getTimestampMs()], [...$fix, 'longitude' => 181]] as $bad) {
            $this->postJson('/api/mobile/roaming/sessions', $body + ['driver_location' => $bad])->assertUnprocessable();
        }
        Http::assertNothingSent();
        $this->assertSame(0, OcpiChargingSession::where('member_id', $this->member->id)->count());
        $near = $fix; $near['latitude'] += rad2deg(99.5 / 6371000);
        $this->postJson('/api/mobile/roaming/sessions', $body + ['driver_location' => $near])->assertStatus(202);
        Http::assertSentCount(2);
    }
    public function test_start_requires_an_owned_existing_vehicle_and_never_sends_invalid_selections(): void {
        $key = app(MobileCatalog::class)->location($this->location)['connectors'][0]['id'];
        $body = ['location_id' => $this->location->id, 'connector_id' => $key, 'driver_location' => $this->driverLocation()];
        $this->postJson('/api/mobile/roaming/sessions', $body)->assertUnprocessable();
        $this->postJson('/api/mobile/roaming/sessions', [...$body, 'vehicle_id' => 0])->assertUnprocessable();
        $other = $this->member->replicate(); $other->email = Str::uuid().'@example.test'; $other->refer_code = Str::random(8); $other->save();
        $foreign = $this->vehicle->replicate(); $foreign->member_id = $other->id; $foreign->save();
        $this->postJson('/api/mobile/roaming/sessions', [...$body, 'vehicle_id' => $foreign->id])->assertUnprocessable();
        $id = $this->vehicle->id; $this->vehicle->delete();
        $this->postJson('/api/mobile/roaming/sessions', [...$body, 'vehicle_id' => $id])->assertUnprocessable();
        $this->assertSame(0, OcpiChargingSession::where('member_id', $this->member->id)->count());
        Http::assertNothingSent();
    }
    public function test_selected_vehicle_is_retained_in_progress_and_history_after_vehicle_changes(): void {
        $s = $this->start();
        $name = $s->snapshot['vehicle'];
        $this->assertSame($this->vehicle->id, $s->snapshot['vehicle_id']);
        $this->assertSame('TEST 123', $s->snapshot['license_plate']);
        Http::assertSent(fn ($r) => $r->method() === 'POST' && !isset($r['vehicle_id']) && !isset($r['license_plate']));
        $this->vehicle->update(['license_plate' => 'EDITED']);
        $this->fake([$this->payload($s)]);
        $this->getJson('/api/mobile/roaming/sessions/'.$s->id)->assertOk()
            ->assertJsonPath('data.vehicle', $name)->assertJsonPath('data.license_plate', 'TEST 123');
        $this->vehicle->delete();
        $this->fake([$this->payload($s, 'COMPLETED', 0.3)]);
        $this->getJson('/api/mobile/roaming/sessions/'.$s->id)->assertOk()->assertJsonPath('data.license_plate', 'TEST 123');
        $this->getJson('/api/mobile/charging/history')->assertOk()->assertJsonPath('data.0.vehicle', $name)
            ->assertJsonPath('data.0.license_plate', 'TEST 123');
        $this->getJson('/api/mobile/charging/history/ocpi/'.$s->id)->assertOk()->assertJsonPath('data.license_plate', 'TEST 123');
    }
    private function payload(OcpiChargingSession $s, string $status = 'ACTIVE', float $kwh = 0.1): array {
        return ['id' => 'session-1', 'country_code' => 'MY', 'party_id' => 'TST', 'status' => $status, 'kwh' => $kwh,
            'location_id' => $this->location->external_id, 'evse_uid' => $s->evse_uid, 'connector_id' => $s->connector_id,
            'authorization_reference' => $s->id, 'cdr_token' => ['uid' => $s->token_uid, 'type' => 'APP_USER', 'country_code' => 'MY', 'party_id' => 'FYP', 'contract_id' => 'MY-FYP-test'],
            'auth_method' => 'COMMAND', 'currency' => 'MYR', 'start_date_time' => $s->created_at->copy()->subMinute()->toIso8601String(),
            'last_updated' => now()->toIso8601String(), ...($status === 'COMPLETED' ? ['end_date_time' => now()->toIso8601String()] : [])];
    }
    private function commandCallback(OcpiChargingSession $s, string $result = 'ACCEPTED') {
        return $this->postJson('/ocpi/2.2.1/commands/'.$s->command_id, ['result' => $result], ['Authorization' => 'Token '.base64_encode('test-incoming')]);
    }
    public function test_demo_battery_uses_confirmed_energy_and_keeps_the_starting_vehicle_capacity(): void {
        $s = $this->start();
        $flow = app(ChargingFlow::class);
        $this->assertNull($flow->view($s)['battery']);
        $this->vehicle->model->update(['battery_capacity' => 120]);
        $this->fake([$this->payload($s, 'ACTIVE', 6)]);
        $response = $this->getJson('/api/mobile/roaming/sessions/'.$s->id)->assertOk()
            ->assertJsonPath('data.battery.source', 'simulated')
            ->assertJsonPath('data.battery.percent', 60)
            ->assertJsonPath('data.battery.remaining_percent', 40)
            ->assertJsonPath('data.battery.capacity_kwh', 60)
            ->assertJsonPath('data.battery.capacity_assumed', false);
        $this->fake([], 'ACCEPTED', true);
        $this->getJson('/api/mobile/roaming/sessions/'.$s->id)->assertOk()
            ->assertJsonPath('data.battery', $response->json('data.battery'));
        $this->fake([$this->payload($s, 'COMPLETED', 60)]);
        $this->getJson('/api/mobile/roaming/sessions/'.$s->id)->assertOk()
            ->assertJsonPath('data.battery.percent', 100)->assertJsonPath('data.battery.remaining_percent', 0);
    }
    public function test_legacy_sessions_have_no_invented_battery_reading(): void {
        $s = $this->start();
        $snapshot = $s->snapshot; unset($snapshot['battery_simulation']);
        $s->update(['snapshot' => $snapshot]);
        $this->fake([$this->payload($s)]);
        $this->getJson('/api/mobile/roaming/sessions/'.$s->id)->assertOk()->assertJsonPath('data.battery', null);
    }

    public function test_trip_battery_starts_at_98_and_advances_from_confirmed_energy(): void {
        $s = $this->start(['initial_soc' => 98]);
        $this->assertEquals(98, $s->snapshot['battery_simulation']['starting_percent']);
        $this->fake([$this->payload($s, 'ACTIVE', 0)]);
        $this->getJson('/api/mobile/roaming/sessions/'.$s->id)->assertOk()
            ->assertJsonPath('data.battery.starting_percent', 98)->assertJsonPath('data.battery.percent', 98)
            ->assertJsonPath('data.battery.remaining_percent', 2);
        $this->fake([$this->payload($s, 'ACTIVE', 0.6)]);
        $this->getJson('/api/mobile/roaming/sessions/'.$s->id)->assertOk()
            ->assertJsonPath('data.battery.percent', 99)->assertJsonPath('data.battery.remaining_percent', 1);
        $this->fake([$this->payload($s, 'COMPLETED', 1.2)]);
        $this->getJson('/api/mobile/roaming/sessions/'.$s->id)->assertOk()
            ->assertJsonPath('data.battery.starting_percent', 98)->assertJsonPath('data.battery.percent', 100)
            ->assertJsonPath('data.battery.remaining_percent', 0);
    }

    public function test_zero_battery_is_preserved_and_invalid_or_full_batteries_never_start(): void {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $key = app(MobileCatalog::class)->location($this->location)['connectors'][0]['id'];
        foreach ([null, '', 'invalid', -1, 100, 101, []] as $value) {
            $this->postJson('/api/mobile/roaming/sessions', ['location_id' => $this->location->id, 'connector_id' => $key,
                'vehicle_id' => $this->vehicle->id, 'driver_location' => $this->driverLocation(), 'initial_soc' => $value])
                ->assertUnprocessable()->assertJsonValidationErrors('initial_soc');
        }
        Http::assertNothingSent();
        $s = $this->start(['initial_soc' => 0]);
        $this->fake([$this->payload($s, 'ACTIVE', 0)]);
        $this->getJson('/api/mobile/roaming/sessions/'.$s->id)->assertOk()
            ->assertJsonPath('data.battery.starting_percent', 0)->assertJsonPath('data.battery.percent', 0);
    }

    public function test_target_is_frozen_and_the_provider_energy_limit_matches_the_selected_range(): void {
        $s = $this->start(['initial_soc'=>50, 'target_soc'=>80]);
        $this->assertEquals(80, $s->snapshot['battery_simulation']['target_percent']);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/simulation/charging-targets')
            && $r['authorization_reference'] === $s->id && abs($r['energy_kwh'] - 18) < 0.000001);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/START_SESSION') && !isset($r['target_soc']) && !isset($r['initial_soc']));
        $this->fake([$this->payload($s, 'COMPLETED', 18)]);
        $this->getJson('/api/mobile/roaming/sessions/'.$s->id)->assertOk()->assertJsonPath('data.status','completed')
            ->assertJsonPath('data.battery.percent',80)->assertJsonPath('data.battery.target_percent',80);
    }

    public function test_invalid_targets_and_failed_target_setup_never_send_a_start_command(): void {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $key = app(MobileCatalog::class)->location($this->location)['connectors'][0]['id'];
        $body = ['location_id'=>$this->location->id, 'connector_id'=>$key, 'vehicle_id'=>$this->vehicle->id,
            'driver_location'=>$this->driverLocation(), 'initial_soc'=>50];
        foreach ([null, '', -1, 0, 49, 50, 101] as $target) {
            $this->postJson('/api/mobile/roaming/sessions', [...$body,'target_soc'=>$target])->assertUnprocessable();
        }
        Http::assertNothingSent();
        Http::swap(new Factory()); Http::fake(['*'=>Http::response([],503)]);
        $this->postJson('/api/mobile/roaming/sessions', [...$body,'target_soc'=>80])->assertStatus(503);
        Http::assertSentCount(1);
        Http::assertNotSent(fn ($r)=>str_contains($r->url(),'/START_SESSION'));
        $this->assertSame('failed',OcpiChargingSession::where('member_id',$this->member->id)->firstOrFail()->status);
    }
    public function test_running_cost_is_a_nullable_simulated_estimate_not_a_final_bill(): void {
        $s = $this->start();
        $this->assertNull(app(ChargingFlow::class)->view($s)['cost_estimate']);
        $data = $this->payload($s); $data['total_cost'] = ['excl_vat' => 1, 'incl_vat' => 1.06];
        $this->fake([$data]);
        $this->getJson('/api/mobile/roaming/sessions/'.$s->id)->assertOk()
            ->assertJsonPath('data.cost_estimate.currency', 'MYR')->assertJsonPath('data.cost_estimate.total', 1.06);
        $this->assertNull($s->fresh()->chargeRecord);
        foreach ([-1, 0.001, '1.00', null] as $invalid) {
            $data['total_cost']['incl_vat'] = $invalid; $s->refresh()->update(['payload' => $data]);
            $this->assertNull(app(ChargingFlow::class)->view($s->fresh())['cost_estimate']);
        }
        $data['total_cost']['incl_vat'] = 0; $s->update(['payload' => $data]);
        $this->assertSame(0.0, app(ChargingFlow::class)->view($s->fresh())['cost_estimate']['total']);
    }
    public function test_start_waits_for_session_confirmation_and_rejects_duplicate_starts(): void {
        $s = $this->start(); $this->assertSame('pending_start', $s->status);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/START_SESSION') && $r->method() === 'POST' && $r['authorization_reference'] === $s->id && $r['connector_id'] === '1' && $r['token']['type'] === 'APP_USER');
        $this->commandCallback($s)->assertOk(); $this->assertSame('pending_start', $s->fresh()->status);
        $this->postJson('/api/mobile/roaming/sessions', ['location_id' => $this->location->id, 'connector_id' => str_repeat('x', 64), 'vehicle_id' => $this->vehicle->id, 'driver_location' => $this->driverLocation()])->assertConflict();
        Http::assertSentCount(2);
        $this->fake([$this->payload($s)]);
        $this->getJson('/api/mobile/roaming/sessions/'.$s->id)->assertOk()->assertJsonPath('data.status', 'active')->assertJsonPath('data.kwh', 0.1);
    }
    public function test_stop_is_idempotent_and_completed_summary_is_saved(): void {
        $s = $this->start(); $this->fake([$this->payload($s)]); app(ChargingFlow::class)->refresh($s);
        $this->fake();
        $this->postJson('/api/mobile/roaming/sessions/'.$s->id.'/stop')->assertStatus(202)->assertJsonPath('data.status', 'pending_stop');
        $this->postJson('/api/mobile/roaming/sessions/'.$s->id.'/stop')->assertStatus(202); Http::assertSentCount(1);
        $this->commandCallback($s->fresh())->assertOk(); $this->assertSame('pending_stop', $s->fresh()->status);
        $this->fake([$this->payload($s, 'COMPLETED', 0.3)]);
        $this->getJson('/api/mobile/roaming/sessions/'.$s->id)->assertOk()->assertJsonPath('data.status', 'completed')->assertJsonPath('data.kwh', 0.3);
        $this->getJson('/api/mobile/roaming/sessions')->assertOk()->assertJsonPath('data.0.id', $s->id);
        $this->fake([$this->payload($s)]); app(ChargingFlow::class)->refresh($s->fresh()); Http::assertNothingSent();
    }
    public function test_other_member_cannot_read_or_stop_a_session_and_secrets_are_not_returned(): void {
        $s = $this->start();
        $r = $this->getJson('/api/mobile/roaming/sessions')->assertOk();
        $this->assertStringNotContainsString($s->token_uid, $r->getContent());
        $other = Member::create(['full_name' => 'Other', 'phone_no' => '', 'refer_code' => Str::random(8), 'status' => 'active', 'email' => Str::uuid().'@example.test', 'password' => 'unused']);
        Sanctum::actingAs($other);
        $otherVehicle = $this->vehicle->replicate(); $otherVehicle->member_id = $other->id; $otherVehicle->save();
        $this->getJson('/api/mobile/roaming/sessions/'.$s->id)->assertNotFound();
        $this->postJson('/api/mobile/roaming/sessions/'.$s->id.'/stop')->assertNotFound();
        $this->getJson('/api/mobile/roaming/sessions')->assertJsonCount(0, 'data');
        $key = app(MobileCatalog::class)->location($this->location)['connectors'][0]['id'];
        $this->postJson('/api/mobile/roaming/sessions', ['location_id' => $this->location->id, 'connector_id' => $key, 'vehicle_id' => $otherVehicle->id, 'driver_location' => $this->driverLocation()])->assertConflict();
    }
    public function test_unavailable_stale_and_real_partners_cannot_start_demo_commands(): void {
        $key = app(MobileCatalog::class)->location($this->location)['connectors'][0]['id'];
        $body = ['location_id' => $this->location->id, 'connector_id' => $key, 'vehicle_id' => $this->vehicle->id, 'driver_location' => $this->driverLocation()];
        $this->partner->update(['catalog_synced_at' => now()->subHour()]);
        $this->postJson('/api/mobile/roaming/sessions', $body)->assertConflict();
        $this->partner->update(['catalog_synced_at' => now(), 'is_simulated' => false]);
        $this->postJson('/api/mobile/roaming/sessions', $body)->assertUnprocessable();
        $this->partner->update(['is_simulated' => true]);
        $data = $this->location->payload; $data['evses'][0]['status'] = 'CHARGING'; $this->location->update(['payload' => $data]);
        $this->postJson('/api/mobile/roaming/sessions', $body)->assertConflict();
        Http::assertNothingSent();
    }
    public function test_rejected_start_is_failed_but_network_timeout_remains_pending(): void {
        $this->fake([], 'REJECTED'); $s = $this->start(); $this->assertSame('failed', $s->status);
        $this->fake([], 'ACCEPTED', true); $next = $this->start();
        $this->assertSame('pending_start', $next->status); $this->assertNotNull($next->warning);
        $this->fake(); $next->update(['command_deadline' => now()->subMinute()]);
        $this->getJson('/api/mobile/roaming/sessions/'.$next->id)->assertJsonPath('data.status', 'pending_start');
        $this->assertStringContainsString('unknown', $next->fresh()->warning);
    }
    public function test_callbacks_are_partner_scoped_and_duplicates_cannot_change_result(): void {
        $s = $this->start();
        $foreign = $this->partner->replicate(); $foreign->party_id = 'OTH'; $foreign->incoming_token = 'other-incoming';
        $foreign->incoming_token_hash = hash('sha256', 'other-incoming'); $foreign->save();
        $this->postJson('/ocpi/2.2.1/commands/'.$s->command_id, ['result' => 'FAILED'], ['Authorization' => 'Token '.base64_encode('other-incoming')])->assertNotFound();
        $this->commandCallback($s, 'INVALID')->assertStatus(400);
        $this->commandCallback($s, 'FAILED')->assertOk(); $this->commandCallback($s)->assertOk();
        $this->assertSame('failed', $s->fresh()->status); $this->assertSame('FAILED', $s->fresh()->command_result);
    }
    public function test_regressing_or_mismatched_readings_preserve_last_verified_data(): void {
        $s = $this->start(); $this->fake([$this->payload($s)]); app(ChargingFlow::class)->refresh($s);
        foreach (['kwh' => -1, 'connector_id' => 'OTHER', 'country_code' => 'ZZ', 'kwh-string' => '0.5', 'last_updated' => '2020-01-01T00:00:00Z'] as $key => $value) {
            $data = $this->payload($s); $data[$key === 'kwh-string' ? 'kwh' : $key] = $value; $this->fake([$data]);
            $view = app(ChargingFlow::class)->view(app(ChargingFlow::class)->refresh($s->fresh()));
            $this->assertSame(0.1, $view['kwh']); $this->assertNotNull($view['warning']);
        }
    }
    public function test_unsafe_pagination_is_not_followed_and_outage_preserves_active_session(): void {
        $s = $this->start(); $this->fake([$this->payload($s)]); app(ChargingFlow::class)->refresh($s);
        $this->fake([], 'ACCEPTED', false, 'http://127.0.0.1:8000/private');
        app(ChargingFlow::class)->refresh($s->fresh()); Http::assertSentCount(1);
        $this->assertSame('active', $s->fresh()->status);
        $this->fake([], 'ACCEPTED', true);
        $this->getJson('/api/mobile/roaming/sessions/'.$s->id)->assertOk()->assertJsonPath('data.kwh', 0.1);
        $this->assertNotNull($s->fresh()->warning);
    }
    public function test_failed_stop_keeps_session_active_and_allows_explicit_retry(): void {
        $s = $this->start(); $this->fake([$this->payload($s)]); app(ChargingFlow::class)->refresh($s);
        $this->fake([], 'REJECTED');
        $this->postJson('/api/mobile/roaming/sessions/'.$s->id.'/stop')->assertStatus(202)->assertJsonPath('data.status', 'active');
        $this->fake(); $this->postJson('/api/mobile/roaming/sessions/'.$s->id.'/stop')->assertStatus(202)->assertJsonPath('data.status', 'pending_stop');
    }
    public function test_disabled_demo_cannot_send_commands(): void {
        config(['ocpi.enabled' => false]);
        $this->getJson('/api/mobile/roaming/sessions')->assertNotFound();
        $this->postJson('/api/mobile/roaming/sessions', ['location_id' => $this->location->id, 'connector_id' => str_repeat('a', 64)])->assertNotFound();
        Http::assertNothingSent();
    }
    public function test_guest_and_admin_tokens_cannot_access_member_demo_sessions(): void {
        $s = $this->start();
        Sanctum::actingAs(new \App\Models\Admin(['id' => $this->member->id]));
        $this->getJson('/api/mobile/roaming/sessions')->assertForbidden();
        $this->getJson('/api/mobile/roaming/sessions/'.$s->id)->assertForbidden();
        $this->postJson('/api/mobile/roaming/sessions/'.$s->id.'/stop')->assertForbidden();
        app('auth')->forgetGuards();
        $this->getJson('/api/mobile/roaming/sessions')->assertUnauthorized();
        $this->postJson('/api/mobile/roaming/sessions', [])->assertUnauthorized();
    }
    public function test_stop_timeout_requires_fresh_active_evidence_before_retry(): void {
        $s = $this->start();
        $data = $this->payload($s); $data['last_updated'] = now()->subSeconds(40)->toIso8601String();
        $this->fake([$data]); app(ChargingFlow::class)->refresh($s);
        $this->fake(); app(ChargingFlow::class)->stop($s->fresh());
        $s->fresh()->update(['command_deadline' => now()->subSeconds(20)]);
        $this->fake([$data]);
        $old = app(ChargingFlow::class)->refresh($s->fresh());
        $this->assertSame('pending_stop', $old->status);
        $this->assertStringContainsString('old', $old->warning);
        $data['last_updated'] = now()->toIso8601String(); $this->fake([$data]);
        $fresh = app(ChargingFlow::class)->refresh($old);
        $this->assertSame('active', $fresh->status);
        $this->assertStringContainsString('try stopping again', $fresh->warning);
    }
}
