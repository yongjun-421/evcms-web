<?php

namespace Tests\Integration;

use App\Models\{Admin, Charger, ChargingSession, Member, OcpiCatalogObject, OcpiChargingSession, OcpiPartner};
use App\Services\Ocpi\MobileCatalog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\{DB, Http};
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChargerCodeTest extends TestCase
{
    use DatabaseTransactions;

    private Member $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('evcms_local', DB::connection()->getDatabaseName());
        Http::preventStrayRequests();
        $this->member = Member::create(['full_name' => 'QR test', 'phone_no' => '', 'refer_code' => Str::random(8),
            'status' => 'active', 'email' => Str::uuid().'@example.test', 'password' => 'unused']);
        Sanctum::actingAs($this->member);
    }

    private function catalog(string $party = 'QRA', bool $simulated = true): OcpiPartner
    {
        $partner = OcpiPartner::create(['name' => 'QR simulated provider', 'country_code' => 'MY', 'party_id' => $party,
            'role' => 'CPO', 'status' => 'connected', 'is_simulated' => $simulated, 'catalog_synced_at' => now(),
            'allowed_origin' => 'http://127.0.0.1:9000', 'outgoing_token' => 'never-expose-this-token']);
        $data = json_decode(file_get_contents(base_path('tools/ocpi-partner/catalog.json')), true);
        foreach (['locations', 'tariffs'] as $kind) foreach ($data[$kind] as $payload) {
            $payload['party_id'] = $party;
            OcpiCatalogObject::create(['ocpi_partner_id' => $partner->id, 'country_code' => 'MY', 'party_id' => $party,
                'kind' => $kind, 'external_id' => $payload['id'], 'payload' => $payload, 'present' => true, 'source_updated_at' => now()]);
        }
        return $partner;
    }

    private function row(OcpiPartner $partner, string $location = 'DEMO-ARRIVAL'): OcpiCatalogObject
    {
        return OcpiCatalogObject::where('ocpi_partner_id', $partner->id)->where('kind', 'locations')->where('external_id', $location)->firstOrFail();
    }

    private function scan(string $code)
    {
        return $this->postJson('/api/mobile/charging/resolve-code', ['code' => $code]);
    }

    public function test_local_numbers_and_legacy_urls_resolve_only_existing_local_chargers(): void
    {
        $station = DB::table('stations')->insertGetId(['name' => 'QR local', 'operator' => 'Test', 'address' => 'Test',
            'picture' => '', 'latitude' => 3, 'longitude' => 101, 'operating_hours' => '24 Hours', 'created_at' => now(), 'updated_at' => now()]);
        $charger = Charger::create(['station_id' => $station, 'connector_type' => 'Type 2', 'power_output' => 22, 'status' => 'available', 'fee' => 0.5]);
        foreach ([(string) $charger->id, ' https://example.test/chargers/'.$charger->id.'/?label=test '] as $code) {
            $this->scan($code)->assertOk()->assertExactJson(['data' => ['source' => 'local', 'charger_id' => (string) $charger->id]]);
        }
        $this->scan('999999999999999')->assertNotFound();
        $this->scan('CHARGER')->assertUnprocessable();
        $this->assertSame('available', $charger->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_simulated_location_and_connector_codes_preserve_provider_and_connector_identity_without_starting(): void
    {
        $partner = $this->catalog();
        $other = $this->catalog('QRB');
        $location = $this->row($partner);
        $before = [ChargingSession::count(), OcpiChargingSession::count()];
        $this->scan('FYP-OCPI:MY:QRA:DEMO-ARRIVAL')->assertOk()->assertJsonPath('data.source', 'ocpi')
            ->assertJsonPath('data.station.id', $location->id)->assertJsonPath('data.connector_id', null)
            ->assertJsonPath('data.station.is_simulated', true);
        $expected = app(MobileCatalog::class)->connectorKey($location, 'Arrival-CCS', '1');
        $response = $this->scan('FYP-OCPI:MY:QRA:DEMO-ARRIVAL:Arrival-CCS:1')->assertOk()
            ->assertJsonPath('data.connector_id', $expected)->assertJsonPath('data.station.stale', false);
        $this->assertStringNotContainsString('never-expose-this-token', $response->getContent());
        $this->scan('FYP-OCPI:MY:QRB:DEMO-ARRIVAL')->assertOk()->assertJsonPath('data.station.id', $this->row($other)->id);
        $this->assertSame($before, [ChargingSession::count(), OcpiChargingSession::count()]);
        Http::assertNothingSent();
    }

    public function test_malformed_codes_and_arbitrary_links_never_trigger_upstream_requests(): void
    {
        foreach (['', 'CHARGER', 'javascript:alert(1)', 'file:///12', 'https://example.test/login',
            'FYP-OCPI:MY:QRA:DEMO-ARRIVAL:Arrival-CCS', 'FYP-OCPI:MY:QRA:../private',
            'FYP-OCPI:MY:QRA:DEMO-ARRIVAL:Arrival-CCS:1:extra', "12\0bad", str_repeat('x', 513)] as $code) {
            $this->scan($code)->assertUnprocessable();
        }
        Http::assertNothingSent();
    }

    public function test_unknown_hidden_removed_and_non_simulated_targets_cannot_be_opened(): void
    {
        $partner = $this->catalog();
        foreach (['FYP-OCPI:MY:XXX:DEMO-ARRIVAL', 'FYP-OCPI:MY:QRA:MISSING',
            'FYP-OCPI:MY:QRA:DEMO-ARRIVAL:missing:1', 'FYP-OCPI:MY:QRA:DEMO-ARRIVAL:Arrival-CCS:99'] as $code) {
            $this->scan($code)->assertNotFound();
        }
        $location = $this->row($partner);
        $payload = $location->payload; $payload['evses'][1]['status'] = 'REMOVED';
        $location->update(['payload' => $payload]);
        $this->scan('FYP-OCPI:MY:QRA:DEMO-ARRIVAL:Arrival-CCS:1')->assertNotFound();
        $payload['publish'] = false; $location->update(['payload' => $payload]);
        $this->scan('FYP-OCPI:MY:QRA:DEMO-ARRIVAL')->assertNotFound();
        $payload['publish'] = true; $location->update(['payload' => $payload, 'present' => false]);
        $this->scan('FYP-OCPI:MY:QRA:DEMO-ARRIVAL')->assertNotFound();
        $this->catalog('REA', false);
        $this->scan('FYP-OCPI:MY:REA:DEMO-ARRIVAL')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_occupied_connectors_and_provider_outages_keep_the_scanned_identity_and_warnings(): void
    {
        $partner = $this->catalog();
        $partner->update(['status' => 'disconnected', 'catalog_error' => 'Provider unavailable']);
        $location = $this->row($partner, 'DEMO-HUB');
        $payload = $location->payload; $payload['evses'][1]['status'] = 'CHARGING';
        $location->update(['payload' => $payload]);
        $this->scan('FYP-OCPI:MY:QRA:DEMO-HUB:Bay-2:1')->assertOk()
            ->assertJsonPath('data.station.stale', true)->assertJsonPath('data.station.connectors.1.availability', 'occupied')
            ->assertJsonPath('data.connector_id', app(MobileCatalog::class)->connectorKey($location, 'Bay-2', '1'));
        Http::assertNothingSent();
    }

    public function test_guest_and_admin_accounts_cannot_resolve_member_charger_codes(): void
    {
        Sanctum::actingAs(new Admin(['id' => $this->member->id]));
        $this->scan('12')->assertForbidden();
        app('auth')->forgetGuards();
        $this->scan('12')->assertUnauthorized();
        Http::assertNothingSent();
    }
}
