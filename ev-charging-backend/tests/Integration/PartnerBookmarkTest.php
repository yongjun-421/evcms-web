<?php
namespace Tests\Integration;
use App\Models\{Member, OcpiCatalogObject, OcpiPartner, Bookmark};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\{DB, Http};
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PartnerBookmarkTest extends TestCase {
    use DatabaseTransactions;
    private Member $member;
    private OcpiCatalogObject $location;
    protected function setUp(): void {
        parent::setUp();
        $this->assertSame('evcms_local', DB::connection()->getDatabaseName());
        Http::preventStrayRequests();
        $this->member = $this->member(); Sanctum::actingAs($this->member);
        $partner = OcpiPartner::create(['name'=>'Bookmark provider','country_code'=>'MY','party_id'=>'BKM','role'=>'CPO',
            'status'=>'connected','is_simulated'=>true,'catalog_synced_at'=>now(),'allowed_origin'=>'http://127.0.0.1:9000']);
        $fixture = json_decode(file_get_contents(base_path('tools/ocpi-partner/catalog.json')), true);
        $payload = $fixture['locations'][2]; $payload['party_id'] = 'BKM';
        $this->location = OcpiCatalogObject::create(['ocpi_partner_id'=>$partner->id,'kind'=>'locations',
            'external_id'=>$payload['id'],'country_code'=>'MY','party_id'=>'BKM','payload'=>$payload,'present'=>true,'source_updated_at'=>now()]);
    }
    private function member(): Member { return Member::create(['full_name'=>'Bookmark check','phone_no'=>'','refer_code'=>Str::random(8),
        'email'=>Str::uuid().'@example.test','password'=>'unused','status'=>'active']); }
    public function test_partner_bookmarks_are_saved_once_listed_and_scoped_to_the_owner(): void {
        $data = ['ocpi_location_id'=>$this->location->id];
        $id = $this->postJson('/api/mobile/bookmarks',$data)->assertOk()->assertJsonPath('source','ocpi')
            ->assertJsonPath('station',null)->assertJsonPath('partner_station.id',$this->location->id)->json('id');
        $this->postJson('/api/mobile/bookmarks',$data)->assertOk()->assertJsonPath('id',$id);
        $this->getJson('/api/mobile/bookmarks')->assertOk()->assertJsonCount(1)->assertJsonPath('0.unavailable',false);
        $this->getJson('/api/mobile/bookmarks/ocpi/'.$this->location->id)->assertOk()->assertJsonPath('id',$id);
        Sanctum::actingAs($this->member());
        $this->getJson('/api/mobile/bookmarks/ocpi/'.$this->location->id)->assertNotFound();
        $this->getJson('/api/mobile/bookmarks')->assertOk()->assertJsonCount(0);
        $this->deleteJson('/api/mobile/bookmarks/'.$id)->assertNotFound();
        Sanctum::actingAs($this->member);
        $this->deleteJson('/api/mobile/bookmarks/'.$id)->assertOk();
        $this->getJson('/api/mobile/bookmarks/ocpi/'.$this->location->id)->assertNotFound();
        Http::assertNothingSent();
    }
    public function test_removed_partner_stays_identifiable_and_removable_without_substitution(): void {
        $id = $this->postJson('/api/mobile/bookmarks',['ocpi_location_id'=>$this->location->id])->assertOk()->json('id');
        $this->location->delete();
        $this->getJson('/api/mobile/bookmarks')->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.unavailable',true)->assertJsonPath('0.partner_station.id',$this->location->id)
            ->assertJsonPath('0.partner_station.stale',true)->assertJsonPath('0.partner_station.connectors',[]);
        $this->deleteJson('/api/mobile/bookmarks/'.$id)->assertOk();
    }
    public function test_invalid_ambiguous_and_hidden_references_are_not_bookmarked(): void {
        $station = DB::table('stations')->insertGetId(['name'=>'Bookmark local','operator'=>'Test','address'=>'Test','picture'=>'',
            'latitude'=>3,'longitude'=>101,'operating_hours'=>'24 Hours','created_at'=>now(),'updated_at'=>now()]);
        foreach ([[], ['ocpi_location_id'=>'not-a-uuid'], ['ocpi_location_id'=>(string)Str::uuid()],
            ['station_id'=>$station,'ocpi_location_id'=>$this->location->id]] as $data) $this->postJson('/api/mobile/bookmarks',$data)->assertUnprocessable();
        $this->location->update(['present'=>false]);
        $this->postJson('/api/mobile/bookmarks',['ocpi_location_id'=>$this->location->id])->assertUnprocessable();
        $this->assertSame(0,Bookmark::where('member_id',$this->member->id)->count());
        $this->postJson('/api/mobile/bookmarks',['station_id'=>$station])->assertOk()->assertJsonPath('source','local');
    }
}
