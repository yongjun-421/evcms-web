<?php

namespace Tests\Integration;

use App\Models\Member;
use App\Models\OcpiCatalogObject;
use App\Models\OcpiPartner;
use App\Services\Ocpi\CatalogSync;
use App\Services\Ocpi\MobileCatalog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OcpiCatalogTest extends TestCase
{
    use DatabaseTransactions;
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('evcms_local', DB::connection()->getDatabaseName());
        config(['ocpi.enabled' => true]);
        Http::preventStrayRequests();
    }
    private function partner(string $party = 'TST'): OcpiPartner
    {
        return OcpiPartner::create(['name' => 'Test charging network', 'country_code' => 'MY', 'party_id' => $party,
            'role' => 'CPO', 'status' => 'connected', 'is_simulated' => true, 'allowed_origin' => 'http://127.0.0.1:9000',
            'outgoing_token' => 'partner-secret', 'endpoints' => array_map(fn ($kind) => [
                'identifier' => $kind, 'role' => 'SENDER', 'url' => 'http://127.0.0.1:9000/ocpi/2.2.1/'.$kind,
            ], ['locations', 'tariffs'])]);
    }
    private function data(string $party = 'TST'): array
    {
        $data = json_decode(file_get_contents(base_path('tools/ocpi-partner/catalog.json')), true);
        foreach (['locations', 'tariffs'] as $kind) foreach ($data[$kind] as &$item) $item['party_id'] = $party;
        return $data;
    }
    private function serve(array $data, string $mode = ''): void
    {
        Http::swap(new Factory()); Http::preventStrayRequests();
        Http::fake(function ($request) use ($data, $mode) {
            if ($mode === 'offline') return Http::response([], 503);
            $kind = basename(parse_url($request->url(), PHP_URL_PATH));
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);
            $offset = (int) ($query['offset'] ?? 0);
            $items = $data[$kind];
            $headers = ['X-Total-Count' => (string) count($items), 'X-Limit' => '1'];
            if ($offset + 1 < count($items) && $mode !== 'truncated') {
                $next = 'http://127.0.0.1:9000/ocpi/2.2.1/'.$kind.'?offset='.($offset + 1);
                if ($mode === 'unsafe-link') $next = 'http://127.0.0.1:8000/private';
                $headers['Link'] = '<'.$next.'>; rel="next"';
            }
            return Http::response(['status_code' => 1000, 'timestamp' => now()->toIso8601String(), 'data' => array_slice($items, $offset, 1)], 200, $headers);
        });
    }
    private function sync(OcpiPartner $partner): bool { return app(CatalogSync::class)->sync($partner); }
    private function row(OcpiPartner $partner): OcpiCatalogObject
    {
        return OcpiCatalogObject::where('ocpi_partner_id', $partner->id)->where('kind', 'locations')->where('external_id', 'DEMO-HUB')->firstOrFail();
    }
    private function mobileUser(): void { Sanctum::actingAs(new Member(['id' => 999999])); }

    public function test_paginated_sync_and_mobile_contract_use_partner_data(): void
    {
        $p = $this->partner(); $data = $this->data();
        // Fault scenarios are explicit; the interactive demo starts with usable connectors.
        $data['locations'][0]['evses'][1]['status'] = 'CHARGING';
        $data['locations'][0]['evses'][2]['status'] = 'INOPERATIVE';
        $data['locations'][0]['evses'][2]['connectors'][0]['tariff_ids'] = ['MISSING-TARIFF'];
        $this->serve($data);
        $this->assertTrue($this->sync($p));
        Http::assertSentCount(6);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Token '.base64_encode('partner-secret')));
        $this->assertSame(6, OcpiCatalogObject::where('ocpi_partner_id', $p->id)->count());
        $id = $this->row($p)->id;
        $this->assertTrue($this->sync($p));
        $this->assertSame($id, $this->row($p)->id);
        $this->mobileUser();
        $result = $this->getJson('/api/mobile/roaming/locations/'.$id.'/tariffs')->assertOk()
            ->assertJsonPath('data.is_simulated', true)->assertJsonPath('data.stale', false)
            ->assertJsonPath('data.connectors.0.availability', 'available')
            ->assertJsonPath('data.connectors.1.availability', 'occupied')
            ->assertJsonPath('data.connectors.2.availability', 'unavailable')
            ->assertJsonPath('data.connectors.0.tariffs.0.elements.0.rates.0.price', 0.5)
            ->assertJsonPath('data.connectors.2.tariffs', []);
        $this->assertStringContainsString('missing', $result->json('data.connectors.2.pricing_warning'));
        $this->assertStringContainsString('excludes VAT', $result->json('data.connectors.0.tariffs.0.elements.0.rates.0.tax_note'));
        $this->assertStringNotContainsString('partner-secret', $result->getContent());
        $this->assertStringNotContainsString('outgoing_token', $result->getContent());
        $park = OcpiCatalogObject::where('ocpi_partner_id', $p->id)->where('kind', 'locations')->where('external_id', 'DEMO-PARK')->firstOrFail();
        $this->getJson('/api/mobile/roaming/locations/'.$park->id.'/tariffs')->assertOk()
            ->assertJsonCount(3, 'data.connectors')
            ->assertJsonPath('data.connectors.0.standard', 'Type 2')
            ->assertJsonPath('data.connectors.1.standard', 'CCS2')
            ->assertJsonPath('data.connectors.2.standard', 'CHAdeMO')
            ->assertJsonPath('data.connectors.1.availability', 'available')
            ->assertJsonPath('data.connectors.2.tariffs.0.elements.0.rates.0.price', 0.5)
            ->assertJsonPath('data.connectors.0.tariffs.0.elements.0.label', '22:00–06:00 (next day) · Asia/Kuala_Lumpur')
            ->assertJsonPath('data.connectors.0.tariffs.0.elements.0.rates.0.price', 0.3)
            ->assertJsonPath('data.connectors.0.tariffs.0.elements.1.label', '06:00–22:00 · Asia/Kuala_Lumpur')
            ->assertJsonPath('data.connectors.0.tariffs.0.elements.1.rates.0.price', 0.45);
        $arrival = OcpiCatalogObject::where('ocpi_partner_id', $p->id)->where('kind', 'locations')->where('external_id', 'DEMO-ARRIVAL')->firstOrFail();
        $this->getJson('/api/mobile/roaming/locations/'.$arrival->id.'/tariffs')->assertOk()
            ->assertJsonPath('data.is_simulated', true)->assertJsonPath('data.stale', false)
            ->assertJsonCount(3, 'data.connectors')
            ->assertJsonPath('data.connectors.0.availability', 'available')
            ->assertJsonPath('data.connectors.1.availability', 'available')
            ->assertJsonPath('data.connectors.2.availability', 'available');
    }

    public function test_price_and_availability_updates_keep_stable_identities(): void
    {
        $p = $this->partner(); $data = $this->data(); $this->serve($data); $this->assertTrue($this->sync($p));
        $before = app(MobileCatalog::class)->location($this->row($p));
        $data['tariffs'][0]['elements'][0]['price_components'][0]['price'] = 0.75;
        $data['locations'][0]['evses'][0]['status'] = 'OUTOFORDER';
        $data['tariffs'][0]['last_updated'] = '2026-10-29T01:00:00Z';
        $this->serve($data); $this->assertTrue($this->sync($p));
        $after = app(MobileCatalog::class)->location($this->row($p));
        $this->assertSame($before['connectors'][0]['id'], $after['connectors'][0]['id']);
        $this->assertSame(0.75, $after['connectors'][0]['tariffs'][0]['elements'][0]['rates'][0]['price']);
        $this->assertSame('unavailable', $after['connectors'][0]['availability']);
    }

    public function test_map_locations_supply_provider_coordinates_and_only_visible_connectors(): void
    {
        $p = $this->partner(); $data = $this->data();
        $data['locations'][0]['evses'][2]['status'] = 'REMOVED';
        $this->serve($data); $this->assertTrue($this->sync($p));
        $this->mobileUser();
        $result = $this->getJson('/api/mobile/roaming/locations')->assertOk();
        $location = collect($result->json('data'))->firstWhere('id', $this->row($p)->id);
        $this->assertSame('FYP Simulated Charging Network', $location['operator']);
        $this->assertSame(3.1073, $location['latitude']);
        $this->assertSame(101.6067, $location['longitude']);
        $this->assertCount(2, $location['connectors']);
        $this->assertSame('CCS2', $location['connectors'][0]['standard']);
        $this->assertSame('available', $location['connectors'][0]['availability']);
        $this->assertEquals(50, $location['connectors'][0]['power_kw']);
        $this->assertArrayNotHasKey('tariffs', $location['connectors'][0]);
        $this->assertStringNotContainsString('partner-secret', $result->getContent());
    }

    public function test_incomplete_pagination_keeps_entire_previous_snapshot(): void
    {
        $p = $this->partner(); $this->serve($this->data()); $this->assertTrue($this->sync($p));
        $last = $p->fresh()->catalog_synced_at->toIso8601String();
        $this->serve($this->data(), 'truncated'); $this->assertFalse($this->sync($p));
        $this->assertSame(6, OcpiCatalogObject::where('ocpi_partner_id', $p->id)->where('present', true)->count());
        $this->assertSame($last, $p->fresh()->catalog_synced_at->toIso8601String());
        $this->assertTrue(app(MobileCatalog::class)->location($this->row($p))['stale']);
    }

    public function test_foreign_pagination_url_is_never_requested(): void
    {
        $p = $this->partner(); $this->serve($this->data(), 'unsafe-link');
        $this->assertFalse($this->sync($p)); Http::assertSentCount(1);
        $this->assertSame(0, OcpiCatalogObject::where('ocpi_partner_id', $p->id)->count());
    }

    public function test_malformed_prices_never_become_free_charging_and_valid_zero_is_preserved(): void
    {
        $p = $this->partner();
        foreach ([null, -1, '0.5'] as $invalid) {
            $data = $this->data(); $data['tariffs'][0]['elements'][0]['price_components'][0]['price'] = $invalid;
            $this->serve($data); $this->assertFalse($this->sync($p));
        }
        $data['tariffs'][0]['elements'][0]['price_components'][0]['price'] = 0;
        $this->serve($data); $this->assertTrue($this->sync($p));
        $this->assertSame(0.0, app(MobileCatalog::class)->location($this->row($p))['connectors'][0]['tariffs'][0]['elements'][0]['rates'][0]['price']);
    }

    public function test_full_snapshot_removes_old_tariffs_and_removed_evses_are_hidden(): void
    {
        $p = $this->partner(); $data = $this->data(); $this->serve($data); $this->assertTrue($this->sync($p));
        $data['tariffs'] = array_slice($data['tariffs'], 1);
        foreach ($data['locations'][0]['evses'] as &$e) $e['status'] = 'REMOVED';
        unset($e);
        $this->serve($data); $this->assertTrue($this->sync($p));
        $this->assertFalse(app(MobileCatalog::class)->visible($this->row($p)));
        $this->assertFalse(OcpiCatalogObject::where('ocpi_partner_id', $p->id)->where('external_id', 'DC-STANDARD')->first()->present);
        $this->mobileUser();
        $this->getJson('/api/mobile/roaming/locations/'.$this->row($p)->id.'/tariffs')->assertNotFound();
    }

    public function test_network_failure_preserves_data_and_marks_it_stale(): void
    {
        $p = $this->partner(); $this->serve($this->data()); $this->assertTrue($this->sync($p));
        $this->serve($this->data(), 'offline'); $this->assertFalse($this->sync($p));
        $data = app(MobileCatalog::class)->location($this->row($p));
        $this->assertTrue($data['stale']); $this->assertNotEmpty($data['warning']);
        $this->assertSame(0.5, $data['connectors'][0]['tariffs'][0]['elements'][0]['rates'][0]['price']);
    }

    public function test_partner_ownership_and_catalog_ids_are_isolated(): void
    {
        $a = $this->partner(); $b = $this->partner('OTH');
        $this->serve($this->data()); $this->assertTrue($this->sync($a)); $this->assertFalse($this->sync($b));
        $this->serve($this->data('OTH')); $this->assertTrue($this->sync($b));
        $this->assertNotSame($this->row($a)->id, $this->row($b)->id);
        $this->assertSame(6, OcpiCatalogObject::where('ocpi_partner_id', $a->id)->count());
    }

    public function test_older_snapshot_is_rejected_and_unknown_power_is_not_zero(): void
    {
        $p = $this->partner(); $data = $this->data();
        unset($data['locations'][0]['evses'][0]['connectors'][0]['max_electric_power']);
        $this->serve($data); $this->assertTrue($this->sync($p));
        $this->assertNull(app(MobileCatalog::class)->location($this->row($p))['connectors'][0]['power_kw']);
        $data['tariffs'][0]['last_updated'] = '2020-01-01T00:00:00Z';
        $this->serve($data); $this->assertFalse($this->sync($p));
    }

    public function test_mobile_routes_require_member_authentication(): void
    {
        $this->getJson('/api/mobile/roaming/locations')->assertUnauthorized();
        $this->postJson('/api/mobile/roaming/refresh')->assertUnauthorized();
        $this->getJson('/api/mobile/roaming/locations/00000000-0000-4000-8000-000000000001/tariffs')->assertUnauthorized();
    }

    public function test_malformed_conditions_and_duplicate_prices_do_not_replace_saved_prices(): void
    {
        $p = $this->partner(); $this->serve($this->data()); $this->assertTrue($this->sync($p));
        foreach ([['start_time' => 'not a time'], ['min_kwh' => ['invalid']], ['day_of_week' => ['FUNDAY']]] as $restrictions) {
            $data = $this->data(); $data['tariffs'][0]['elements'][0]['restrictions'] = $restrictions;
            $this->serve($data); $this->assertFalse($this->sync($p));
        }
        $data = $this->data();
        $data['tariffs'][0]['elements'][0]['price_components'][] = $data['tariffs'][0]['elements'][0]['price_components'][0];
        $this->serve($data); $this->assertFalse($this->sync($p));
        $this->assertSame(0.5, app(MobileCatalog::class)->location($this->row($p))['connectors'][0]['tariffs'][0]['elements'][0]['rates'][0]['price']);
    }

    public function test_disconnected_partner_is_not_contacted_and_cached_prices_are_stale(): void
    {
        $p = $this->partner(); $this->serve($this->data()); $this->assertTrue($this->sync($p));
        $p->update(['status' => 'disconnected']);
        $this->serve($this->data());
        $this->assertFalse($this->sync($p)); Http::assertNothingSent();
        $this->assertTrue(app(MobileCatalog::class)->location($this->row($p))['stale']);
    }
}
