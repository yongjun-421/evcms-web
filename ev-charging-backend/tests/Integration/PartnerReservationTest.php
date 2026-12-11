<?php
namespace Tests\Integration;
use App\Models\{Admin,Member,OcpiCatalogObject,OcpiPartner,OcpiReservation,OcpiChargingSession,Vehicle,VehicleBrand,VehicleModel};
use App\Services\Ocpi\MobileCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\{DB,Http};
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PartnerReservationTest extends TestCase {
    use DatabaseTransactions;
    private Member $owner;
    private OcpiCatalogObject $location;
    private string $connector;
    private VehicleModel $model;
    protected function setUp(): void {
        parent::setUp();
        $this->assertSame('evcms_local',DB::connection()->getDatabaseName());
        config(['ocpi.enabled'=>true]); Http::preventStrayRequests();
        $this->owner=$this->member();Sanctum::actingAs($this->owner);
        $partner=OcpiPartner::create(['name'=>'Booking provider','country_code'=>'MY','party_id'=>'BKG','role'=>'CPO',
            'status'=>'connected','is_simulated'=>true,'catalog_synced_at'=>now(),'allowed_origin'=>'http://127.0.0.1:9000',
            'outgoing_token'=>'test-only','endpoints'=>[
                ['identifier'=>'commands','role'=>'RECEIVER','url'=>'http://127.0.0.1:9000/ocpi/2.2.1/commands'],
                ['identifier'=>'sessions','role'=>'SENDER','url'=>'http://127.0.0.1:9000/ocpi/2.2.1/sessions'],
            ]]);
        $fixture=json_decode(file_get_contents(base_path('tools/ocpi-partner/catalog.json')),true);
        foreach(['locations','tariffs'] as $kind)foreach($fixture[$kind] as $payload){
            $payload['party_id']='BKG';
            $row=OcpiCatalogObject::create(['ocpi_partner_id'=>$partner->id,'kind'=>$kind,'external_id'=>$payload['id'],
                'country_code'=>'MY','party_id'=>'BKG','present'=>true,'payload'=>$payload,'source_updated_at'=>now()]);
            if($kind==='locations' && $payload['id']==='DEMO-ARRIVAL')$this->location=$row;
        }
        $this->connector=app(MobileCatalog::class)->connectorKey($this->location,'Arrival-CCS','1');
        $brand=VehicleBrand::create(['name'=>'Booking '.Str::uuid()]);
        $this->model=VehicleModel::create(['vehicle_brand_id'=>$brand->id,'name'=>'Test EV','year'=>2026,'connector_type'=>'CCS2','battery_capacity'=>50]);
    }
    private function member():Member{return Member::create(['full_name'=>'Booking test','phone_no'=>'','refer_code'=>Str::random(8),
        'status'=>'active','email'=>Str::uuid().'@example.test','password'=>'unused']);}
    private function data():array{return ['location_id'=>$this->location->id,'connector_id'=>$this->connector,
        'starts_at'=>now()->addHour()->toIso8601String(),'ends_at'=>now()->addHours(2)->toIso8601String()];}
    private function create(array $changes=[]):OcpiReservation{
        $id=$this->postJson('/api/mobile/roaming/reservations',array_replace($this->data(),$changes))->assertCreated()->json('data.id');
        return OcpiReservation::findOrFail($id);
    }
    private function vehicle(Member $member):Vehicle{return Vehicle::create(['member_id'=>$member->id,'model_id'=>$this->model->id,'license_plate'=>'BOOKING TEST','is_default'=>true]);}
    public function test_bookmarked_counts_exclude_reserved_bays_even_for_the_owner_and_release_on_cancel(): void {
        $catalog = app(MobileCatalog::class);
        $count = fn () => collect($catalog->summary($this->location)['connectors'])->where('availability', 'available')->count();
        $before = $count();
        $booking = $this->create();
        $this->postJson('/api/mobile/bookmarks', ['ocpi_location_id' => $this->location->id])->assertOk();
        $this->assertSame($before - 1, $count());
        $saved = $this->getJson('/api/mobile/bookmarks')->assertOk()->json('0.partner_station.connectors');
        $this->assertSame($before - 1, collect($saved)->where('availability', 'available')->count());
        $this->travelTo($booking->starts_at->addMinutes(5));
        $this->assertSame($before - 1, $count(), 'The owner booking is not counted as a free public connector.');
        $owned = collect($catalog->location($this->location)['connectors'])->firstWhere('id', $this->connector);
        $this->assertSame('available', $owned['availability'], 'The owner may charge during the reserved window.');
        Sanctum::actingAs($this->member());
        $this->assertSame($before - 1, $count());
        Sanctum::actingAs($this->owner);
        $this->postJson('/api/mobile/roaming/reservations/'.$booking->id.'/cancel')->assertOk();
        $this->assertSame($before, $count());
        $this->travelBack();
    }
    public function test_future_reserved_bay_cannot_start_until_the_owner_booking_window(): void {
        $this->create();
        $other = $this->member();
        foreach ([$this->owner, $other] as $member) {
            Sanctum::actingAs($member); $vehicle = $this->vehicle($member);
            $this->postJson('/api/mobile/roaming/sessions', ['location_id'=>$this->location->id,
                'connector_id'=>$this->connector, 'vehicle_id'=>$vehicle->id,
                'driver_location'=>['latitude'=>(float)$this->location->payload['coordinates']['latitude'],
                    'longitude'=>(float)$this->location->payload['coordinates']['longitude'], 'accuracy'=>5, 'timestamp'=>now()->getTimestampMs()]])
                ->assertConflict();
        }
        Http::assertNothingSent();
    }
    public function test_vehicle_booking_assigns_a_connector_without_a_type_selection_and_preserves_vehicle_details():void{
        $vehicle=$this->vehicle($this->owner);$data=$this->data();unset($data['connector_id']);$data['vehicle_id']=$vehicle->id;
        $response=$this->postJson('/api/mobile/roaming/reservations',$data)->assertCreated()
            ->assertJsonPath('data.vehicle_id',$vehicle->id)->assertJsonPath('data.license_plate','BOOKING TEST')
            ->assertJsonPath('data.connector_id',$this->connector);
        $id=$response->json('data.id');$name=$response->json('data.vehicle');
        $this->postJson('/api/mobile/roaming/reservations',$data)->assertCreated()->assertJsonPath('data.id',$id);
        $vehicle->delete();
        $this->getJson('/api/mobile/roaming/reservations/'.$id)->assertOk()->assertJsonPath('data.vehicle',$name)->assertJsonPath('data.license_plate','BOOKING TEST');
        $this->assertSame(1,OcpiReservation::where('member_id',$this->owner->id)->count());Http::assertNothingSent();
    }
    public function test_automatic_assignment_skips_booked_bays_and_never_assigns_an_incompatible_connector():void{
        $this->create();$vehicle=$this->vehicle($this->owner);$data=$this->data();unset($data['connector_id']);$data['vehicle_id']=$vehicle->id;
        $ac=app(MobileCatalog::class)->connectorKey($this->location,'Arrival-AC','1');
        $this->postJson('/api/mobile/roaming/reservations',$data)->assertCreated()->assertJsonPath('data.connector_id',$ac);
        $other=$this->member();$otherVehicle=$this->vehicle($other);Sanctum::actingAs($other);
        $this->postJson('/api/mobile/roaming/reservations',[...$data,'vehicle_id'=>$otherVehicle->id])->assertConflict();
        $this->postJson('/api/mobile/roaming/reservations',$data)->assertUnprocessable();
        $this->model->update(['connector_type'=>'Unsupported']);
        $this->postJson('/api/mobile/roaming/reservations',[...$data,'vehicle_id'=>$otherVehicle->id])->assertUnprocessable();
        $this->assertSame(2,OcpiReservation::where('location_id',$this->location->id)->count());Http::assertNothingSent();
    }
    public function test_selected_charger_type_and_vehicle_are_preserved_and_incompatible_types_are_rejected():void{
        $vehicle=$this->vehicle($this->owner);
        $ac=app(MobileCatalog::class)->connectorKey($this->location,'Arrival-AC','1');
        $data=[...$this->data(),'connector_id'=>$ac,'vehicle_id'=>$vehicle->id];
        $id=$this->postJson('/api/mobile/roaming/reservations',$data)->assertCreated()
            ->assertJsonPath('data.connector_id',$ac)->assertJsonPath('data.vehicle_id',$vehicle->id)->json('data.id');
        $this->postJson('/api/mobile/roaming/reservations',$data)->assertCreated()->assertJsonPath('data.id',$id);
        $chademo=app(MobileCatalog::class)->connectorKey($this->location,'Arrival-CHAdeMO','1');
        $this->postJson('/api/mobile/roaming/reservations',[...$data,'connector_id'=>$chademo])->assertUnprocessable();
        $this->assertSame(1,OcpiReservation::where('member_id',$this->owner->id)->count());
        Http::assertNothingSent();
    }
    public function test_future_bookings_are_idempotent_owned_and_editable_without_moving_the_charger():void{
        $data=$this->data();$booking=$this->create($data);
        $this->postJson('/api/mobile/roaming/reservations',$data)->assertCreated()->assertJsonPath('data.id',$booking->id);
        $this->getJson('/api/mobile/roaming/reservations')->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.status','scheduled');
        $this->getJson('/api/mobile/roaming/reservations/'.$booking->id)->assertOk()->assertJsonPath('data.can_edit',true)->assertJsonPath('data.is_simulated',true);
        $update=['starts_at'=>now()->addHours(3)->toIso8601String(),'ends_at'=>now()->addHours(4)->toIso8601String(),'location_id'=>(string)Str::uuid(),'member_id'=>0];
        $this->putJson('/api/mobile/roaming/reservations/'.$booking->id,$update)->assertOk()->assertJsonPath('data.location_id',$this->location->id);
        $this->assertTrue($booking->fresh()->starts_at->equalTo(CarbonImmutable::parse($update['starts_at'])));
        $other=$this->member();Sanctum::actingAs($other);
        $this->getJson('/api/mobile/roaming/reservations')->assertOk()->assertJsonCount(0,'data');
        $this->getJson('/api/mobile/roaming/reservations/'.$booking->id)->assertNotFound();
        $this->putJson('/api/mobile/roaming/reservations/'.$booking->id,$update)->assertNotFound();
        $this->postJson('/api/mobile/roaming/reservations/'.$booking->id.'/cancel')->assertNotFound();
        $this->assertSame($this->owner->id,$booking->fresh()->member_id);
        Http::assertNothingSent();
    }
    public function test_a_reserved_bay_blocks_every_time_and_connector_until_cancellation():void{
        $booking=$this->create();
        $payload=$this->location->payload;
        $extra=$payload['evses'][1]['connectors'][0];$extra['id']='2';$payload['evses'][1]['connectors'][]=$extra;
        $this->location->update(['payload'=>$payload]);
        $key=app(MobileCatalog::class)->connectorKey($this->location,'Arrival-CCS','2');
        Sanctum::actingAs($this->member());
        $this->postJson('/api/mobile/roaming/reservations',array_replace($this->data(),['connector_id'=>$key]))->assertConflict();
        $later=['starts_at'=>$booking->ends_at->addHour()->toIso8601String(),'ends_at'=>$booking->ends_at->addHours(2)->toIso8601String()];
        $this->postJson('/api/mobile/roaming/reservations',array_replace($this->data(),$later))->assertConflict();
        $this->postJson('/api/mobile/roaming/reservations',array_replace($this->data(),['starts_at'=>now()->addDay()->toIso8601String(),'ends_at'=>now()->addDay()->addHour()->toIso8601String()]))->assertConflict();
        $blocked=$this->getJson('/api/mobile/roaming/reservations/availability?location_id='.$this->location->id)->assertOk()->json('data.reserved_connector_ids');
        $this->assertContains($this->connector,$blocked);$this->assertContains($key,$blocked);
        Sanctum::actingAs($this->owner);$this->postJson('/api/mobile/roaming/reservations/'.$booking->id.'/cancel')->assertOk();
        $this->getJson('/api/mobile/roaming/reservations/availability?location_id='.$this->location->id)->assertOk()->assertJsonCount(0,'data.reserved_connector_ids');
        $this->create($later);
        $this->assertSame(2,OcpiReservation::where('location_id',$this->location->id)->count());
    }
    public function test_ending_a_reservation_releases_the_charger_without_requiring_cancellation():void{
        $booking=$this->create();$this->travelTo($booking->ends_at->addSecond());
        $this->location->partner->update(['catalog_synced_at'=>now()]);
        $this->getJson('/api/mobile/roaming/reservations/availability?location_id='.$this->location->id)->assertOk()->assertJsonCount(0,'data.reserved_connector_ids');
        $this->create();$this->travelBack();
    }
    public function test_invalid_time_ranges_and_stale_or_unavailable_chargers_create_nothing():void{
        foreach([
            ['starts_at'=>now()->subHour()->toIso8601String()],
            ['ends_at'=>now()->addMinutes(65)->toIso8601String()],
            ['ends_at'=>now()->addHours(6)->toIso8601String()],
            ['starts_at'=>now()->addDays(91)->toIso8601String(),'ends_at'=>now()->addDays(91)->addHour()->toIso8601String()],
            ['starts_at'=>'invalid'],['connector_id'=>str_repeat('0',64)],
        ] as $change){$response=$this->postJson('/api/mobile/roaming/reservations',array_replace($this->data(),$change));
            $this->assertContains($response->status(),[409,422]);}
        $this->location->partner->update(['catalog_error'=>'Offline']);
        $this->postJson('/api/mobile/roaming/reservations',$this->data())->assertConflict();
        $this->location->partner->update(['catalog_error'=>null]);$this->location->update(['present'=>false]);
        $this->postJson('/api/mobile/roaming/reservations',$this->data())->assertUnprocessable();
        $this->assertSame(0,OcpiReservation::where('member_id',$this->owner->id)->count());
        Http::assertNothingSent();
    }
    public function test_active_window_blocks_other_drivers_and_allows_the_booking_owner_to_start():void{
        $booking=$this->create();$this->travelTo($booking->starts_at->addMinutes(5));
        // Refresh the cached provider information independently of the appointment.
        $this->location->partner->update(['catalog_synced_at'=>now()]);
        $ownVehicle=$this->vehicle($this->owner);
        $driverLocation=['latitude'=>(float)$this->location->payload['coordinates']['latitude'],
            'longitude'=>(float)$this->location->payload['coordinates']['longitude'],'accuracy'=>5,'timestamp'=>now()->getTimestampMs()];
        $other=$this->member();$otherVehicle=$this->vehicle($other);Sanctum::actingAs($other);
        $display=app(MobileCatalog::class)->location($this->location->fresh());
        $connector=collect($display['connectors'])->firstWhere('id',$this->connector);
        $this->assertSame('unavailable',$connector['availability']);$this->assertFalse($connector['booking']['mine']);
        $this->postJson('/api/mobile/roaming/sessions',['location_id'=>$this->location->id,'connector_id'=>$this->connector,'vehicle_id'=>$otherVehicle->id,'driver_location'=>$driverLocation])->assertConflict();
        Http::assertNothingSent();
        Sanctum::actingAs($this->owner);
        $connector=collect(app(MobileCatalog::class)->location($this->location->fresh())['connectors'])->firstWhere('id',$this->connector);
        $this->assertSame('available',$connector['availability']);$this->assertTrue($connector['booking']['mine']);
        Http::fake(['*'=>Http::response(['status_code'=>1000,'timestamp'=>now()->toIso8601String(),'data'=>['configured'=>true,'result'=>'ACCEPTED','timeout'=>30]])]);
        $session=$this->postJson('/api/mobile/roaming/sessions',['location_id'=>$this->location->id,'connector_id'=>$this->connector,'vehicle_id'=>$ownVehicle->id,'driver_location'=>$driverLocation])
            ->assertStatus(202)->json('data.id');
        $this->postJson('/api/mobile/roaming/reservations/'.$booking->id.'/cancel')->assertOk()->assertJsonPath('data.status','cancelled');
        $this->assertSame('pending_start',OcpiChargingSession::findOrFail($session)->status);
        Http::assertSentCount(2);
        $this->travelBack();
    }
    public function test_expiry_and_cancellation_release_the_booking_and_removed_chargers_remain_cancellable():void{
        $booking=$this->create();$this->travelTo($booking->ends_at->addMinute());
        $this->getJson('/api/mobile/roaming/reservations/'.$booking->id)->assertOk()->assertJsonPath('data.status','finished')->assertJsonPath('data.can_cancel',false);
        $this->assertSame(0,OcpiReservation::whereKey($booking->id)->active()->count());$this->travelBack();
        $this->location->delete();
        $this->postJson('/api/mobile/roaming/reservations/'.$booking->id.'/cancel')->assertOk()->assertJsonPath('data.status','cancelled');
        $this->postJson('/api/mobile/roaming/reservations/'.$booking->id.'/cancel')->assertOk();
        $this->getJson('/api/mobile/roaming/reservations')->assertOk()->assertJsonPath('data.0.station.id',$this->location->id);
    }
    public function test_admin_and_guest_accounts_cannot_use_member_booking_routes():void{
        $booking=$this->create();Sanctum::actingAs(new Admin(['id'=>$this->owner->id]));
        $this->getJson('/api/mobile/roaming/reservations')->assertForbidden();
        $this->getJson('/api/mobile/roaming/reservations/'.$booking->id)->assertForbidden();
        $this->postJson('/api/mobile/roaming/reservations',$this->data())->assertForbidden();
        $this->putJson('/api/mobile/roaming/reservations/'.$booking->id,$this->data())->assertForbidden();
        $this->postJson('/api/mobile/roaming/reservations/'.$booking->id.'/cancel')->assertForbidden();
        app('auth')->forgetGuards();$this->getJson('/api/mobile/roaming/reservations')->assertUnauthorized();
    }
}
