<?php

namespace Tests\Integration;

use App\Models\{Admin, Member};
use App\Services\Trip\RoadRouting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\{Cache, DB, Http};
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NavigationRouteTest extends TestCase
{
    use DatabaseTransactions;

    private Member $member;
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('evcms_local', DB::connection()->getDatabaseName());
        config(['cache.default'=>'array','trip_routing.provider' => 'osrm', 'trip_routing.base_url'=>'https://router.project-osrm.org']);
        Cache::flush(); Http::preventStrayRequests();
        $this->member = Member::create(['full_name'=>'Navigation test','phone_no'=>'','refer_code'=>Str::random(8),
            'status'=>'active','email'=>Str::uuid().'@example.test','password'=>'unused']);
        Sanctum::actingAs($this->member);
    }
    private function points(): array
    {
        return [['latitude'=>3.1,'longitude'=>101.1],['latitude'=>3.2,'longitude'=>101.2],['latitude'=>3.3,'longitude'=>101.3]];
    }
    private function road(int $legs = 1): array
    {
        return ['code'=>'Ok','routes'=>[['geometry'=>'encoded-road','distance'=>1000*$legs,'duration'=>60*$legs,
            'legs'=>array_fill(0,$legs,['distance'=>1000,'duration'=>60])]]];
    }
    public function test_navigation_route_keeps_the_pending_charging_stop_in_order(): void
    {
        Http::fake(['*'=>Http::response($this->road(2))]);
        $this->postJson('/api/mobile/trips/directions',['points'=>$this->points()])->assertOk()
            ->assertJsonPath('data.polyline','encoded-road')->assertJsonPath('data.distance_m',2000);
        Http::assertSent(fn($request)=>str_contains($request->url(),'/101.100000,3.100000;101.200000,3.200000;101.300000,3.300000')
            && $request['radiuses']==='100;1000;1000');
    }
    public function test_gps_routing_cache_is_separate_from_broad_address_snapping(): void
    {
        $points = array_slice($this->points(),0,2);
        Http::fake(['*'=>Http::response($this->road())]);
        app(RoadRouting::class)->route(array_map(fn($p)=>['lat'=>$p['latitude'],'lng'=>$p['longitude']],$points));
        $this->postJson('/api/mobile/trips/directions',['points'=>$points])->assertOk();
        $this->postJson('/api/mobile/trips/directions',['points'=>$points])->assertOk();
        Http::assertSentCount(2);
        Http::assertSent(fn($request)=>$request['radiuses']==='100;1000');
        Http::assertSent(fn($request)=>$request['radiuses']==='1000;1000');
    }
    public function test_bad_coordinates_and_non_member_requests_never_call_the_road_service(): void
    {
        foreach ([[],array_slice($this->points(),0,1),array_fill(0,4,$this->points()[0]),
            [['latitude'=>91,'longitude'=>101],$this->points()[1]],array_fill(0,2,$this->points()[0])] as $points) {
            $this->postJson('/api/mobile/trips/directions',['points'=>$points])->assertUnprocessable();
        }
        Sanctum::actingAs(new Admin(['id'=>$this->member->id]));
        $this->postJson('/api/mobile/trips/directions',['points'=>$this->points()])->assertForbidden();
        auth()->forgetGuards();
        $this->postJson('/api/mobile/trips/directions',['points'=>$this->points()])->assertUnauthorized();
        Http::assertNothingSent();
    }
    public function test_missing_roads_and_upstream_failures_never_return_fake_directions(): void
    {
        Http::fake(['*'=>Http::sequence()->push(['code'=>'NoSegment'])->push(['code'=>'Ok','routes'=>[]])]);
        $this->postJson('/api/mobile/trips/directions',['points'=>$this->points()])->assertUnprocessable()->assertJsonMissingPath('data.polyline');
        $this->postJson('/api/mobile/trips/directions',['points'=>$this->points()])->assertStatus(503)->assertJsonMissingPath('data.polyline');
    }

    public function test_turn_guidance_preserves_leg_order_and_only_exposes_valid_maneuvers(): void
    {
        $body = $this->road(2);
        foreach ($body['routes'][0]['legs'] as $index => &$leg) {
            $leg['steps'] = [
                ['distance'=>600, 'duration'=>40, 'name'=>'First road', 'maneuver'=>['type'=>'depart','location'=>[101.1+$index/10,3.1+$index/10]]],
                ['distance'=>400, 'duration'=>20, 'name'=>'Jalan Test', 'maneuver'=>['type'=>'turn','modifier'=>'left','location'=>[101.15+$index/10,3.15+$index/10]]],
                ['distance'=>0, 'duration'=>0, 'name'=>'', 'maneuver'=>['type'=>'arrive','location'=>[101.2+$index/10,3.2+$index/10]]],
            ];
        }
        unset($leg);
        $invalid = $body;
        $invalid['routes'][0]['legs'][0]['steps'][1]['duration'] = -20;
        Http::fake(['*'=>Http::sequence()->push($body)->push($invalid)]);
        $this->postJson('/api/mobile/trips/directions',['points'=>$this->points()])->assertOk()
            ->assertJsonPath('data.guidance.duration_s',120)
            ->assertJsonPath('data.guidance.legs.0.steps.1.modifier','left')
            ->assertJsonPath('data.guidance.legs.0.steps.1.name','Jalan Test')
            ->assertJsonPath('data.guidance.legs.1.steps.2.type','arrive')
            ->assertJsonMissingPath('data.guidance.legs.0.steps.0.geometry');
        Http::assertSent(fn($request)=>$request['steps']==='true');

        Cache::flush();
        $this->postJson('/api/mobile/trips/directions',['points'=>$this->points()])->assertOk()
            ->assertJsonPath('data.guidance',null)->assertJsonPath('data.duration_s',120);
    }
}
