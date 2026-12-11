<?php

namespace Tests\Integration;

use App\Models\{Admin, Charger, Member, Reservation};
use App\Services\V1\PushNotificationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\{DB, Http};
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReservationAccessTest extends TestCase
{
    use DatabaseTransactions;

    private Member $owner;
    private Member $other;
    private Charger $charger;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('evcms_local', DB::connection()->getDatabaseName());
        Http::preventStrayRequests();
        $make = fn () => Member::create([
            'full_name' => 'Reservation access test', 'phone_no' => '', 'refer_code' => Str::random(8),
            'status' => 'active', 'email' => Str::uuid().'@example.test', 'password' => 'unused',
        ]);
        $this->owner = $make();
        $this->other = $make();
        $station = DB::table('stations')->insertGetId([
            'name' => 'Reservation test station', 'operator' => 'Test', 'address' => 'Test',
            'picture' => '', 'latitude' => 3.1, 'longitude' => 101.6, 'operating_hours' => '24 Hours',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->charger = Charger::create([
            'station_id' => $station, 'connector_type' => 'Type 2', 'power_output' => 22,
            'status' => 'reserved', 'fee' => 0.5,
        ]);
        Sanctum::actingAs($this->owner);
    }

    private function slot(): array
    {
        return ['date' => now()->addDays(2)->toDateString(), 'start_time' => '10:00', 'end_time' => '11:00'];
    }

    private function reservation(Member $member): Reservation
    {
        return Reservation::create($this->slot() + [
            'member_id' => $member->id, 'charger_id' => $this->charger->id, 'status' => 'upcoming',
        ]);
    }

    public function test_history_and_details_only_return_the_signed_in_members_reservations(): void
    {
        $own = $this->reservation($this->owner);
        $foreign = $this->reservation($this->other);

        $this->getJson('/api/mobile/reservations')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
        $this->getJson('/api/mobile/reservations/detail/'.$own->id)->assertOk()
            ->assertJsonPath('data.member_id', $this->owner->id)
            ->assertJsonPath('data.charger.station.id', $this->charger->station_id);
        $this->getJson('/api/mobile/reservations/detail/'.$foreign->id)->assertNotFound();

        Sanctum::actingAs($this->other);
        $this->getJson('/api/mobile/reservations')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $foreign->id);
        $this->getJson('/api/mobile/reservations/detail/'.$foreign->id)->assertOk();
        $this->getJson('/api/mobile/reservations/detail/'.$own->id)->assertNotFound();
    }

    public function test_foreign_update_and_cancellation_leave_the_reservation_and_charger_unchanged(): void
    {
        $foreign = $this->reservation($this->other);
        $beforeReservation = $foreign->fresh()->getAttributes();
        $beforeCharger = $this->charger->fresh()->getAttributes();

        $this->putJson('/api/mobile/reservations/'.$foreign->id, array_replace($this->slot(), [
            'start_time' => '12:00', 'end_time' => '13:00', 'member_id' => $this->owner->id,
        ]))->assertNotFound();
        $this->putJson('/api/mobile/reservations/'.$foreign->id.'/cancel')->assertNotFound();
        $this->assertSame($beforeReservation, $foreign->fresh()->getAttributes());
        $this->assertSame($beforeCharger, $this->charger->fresh()->getAttributes());
    }

    public function test_member_can_update_and_cancel_their_own_reservation(): void
    {
        $own = $this->reservation($this->owner);
        $this->putJson('/api/mobile/reservations/'.$own->id, array_replace($this->slot(), [
            'start_time' => '12:00', 'end_time' => '13:00', 'member_id' => $this->other->id,
        ]))->assertOk();
        $this->assertSame('12:00:00', $own->fresh()->start_time);
        $this->assertSame('13:00:00', $own->fresh()->end_time);
        $this->assertSame($this->owner->id, $own->fresh()->member_id);
        $this->putJson('/api/mobile/reservations/'.$own->id.'/cancel')->assertOk();
        $this->assertSame('cancelled', $own->fresh()->status);
        $this->assertSame('available', $this->charger->fresh()->status);
    }
    public function test_local_charger_is_reserved_for_every_time_until_cancelled_or_ended(): void
    {
        $this->mock(PushNotificationService::class)->shouldReceive('sendReservationConfirmed')->andReturn(true);
        $booking=$this->reservation($this->owner);Sanctum::actingAs($this->other);
        $this->getJson('/api/mobile/reservations/availability?station_id='.$this->charger->station_id)->assertOk()
            ->assertJsonPath('data.reserved_connector_ids.0',(string)$this->charger->id);
        $later=['charger_id'=>$this->charger->id,'date'=>now()->addDays(3)->toDateString(),'start_time'=>'12:00','end_time'=>'13:00'];
        $this->postJson('/api/mobile/reservations',$later)->assertConflict();
        Sanctum::actingAs($this->owner);$this->putJson('/api/mobile/reservations/'.$booking->id.'/cancel')->assertOk();
        $this->getJson('/api/mobile/reservations/availability?station_id='.$this->charger->station_id)->assertOk()->assertJsonCount(0,'data.reserved_connector_ids');
        Sanctum::actingAs($this->other);$this->postJson('/api/mobile/reservations',$later)->assertCreated();
        $this->travelTo(now()->addDays(4));
        $this->getJson('/api/mobile/reservations/availability?station_id='.$this->charger->station_id)->assertOk()->assertJsonCount(0,'data.reserved_connector_ids');
        $this->travelBack();
    }

    public function test_creating_a_reservation_assigns_the_signed_in_member(): void
    {
        $this->mock(PushNotificationService::class)->shouldReceive('sendReservationConfirmed')
            ->once()->withArgs(fn ($member, $message) => $member->id === $this->owner->id)->andReturn(true);
        $id = $this->postJson('/api/mobile/reservations', $this->slot() + [
            'charger_id' => $this->charger->id, 'member_id' => $this->other->id,
        ])->assertCreated()->assertJsonPath('data.member_id', $this->owner->id)->json('data.id');
        $this->getJson('/api/mobile/reservations/detail/'.$id)->assertOk();
        $this->assertSame(0, Reservation::where('member_id', $this->other->id)->count());
    }

    public function test_unknown_reservations_are_not_found(): void
    {
        $this->getJson('/api/mobile/reservations/detail/2147483647')->assertNotFound();
        $this->putJson('/api/mobile/reservations/2147483647', $this->slot())->assertNotFound();
        $this->putJson('/api/mobile/reservations/2147483647/cancel')->assertNotFound();
    }

    public function test_guests_and_admin_accounts_cannot_use_mobile_reservation_routes(): void
    {
        $own = $this->reservation($this->owner);
        // An admin ID may numerically match a member ID in the separate tables.
        Sanctum::actingAs(new Admin(['id' => $this->owner->id]));
        $this->assertRoutesReject($own, 403);
        app('auth')->forgetGuards();
        $this->assertRoutesReject($own, 401);
        $this->assertSame('upcoming', $own->fresh()->status);
        $this->assertSame('reserved', $this->charger->fresh()->status);
    }

    private function assertRoutesReject(Reservation $reservation, int $status): void
    {
        $this->getJson('/api/mobile/reservations')->assertStatus($status);
        $this->getJson('/api/mobile/reservations/detail/'.$reservation->id)->assertStatus($status);
        $this->postJson('/api/mobile/reservations', $this->slot() + ['charger_id' => $this->charger->id])->assertStatus($status);
        $this->putJson('/api/mobile/reservations/'.$reservation->id, $this->slot())->assertStatus($status);
        $this->putJson('/api/mobile/reservations/'.$reservation->id.'/cancel')->assertStatus($status);
    }
}
