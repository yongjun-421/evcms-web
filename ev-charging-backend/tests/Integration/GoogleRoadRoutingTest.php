<?php

namespace Tests\Integration;

use App\Services\Trip\{GoogleRoadRouting, NavigationGuidance, RoadRouting};
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class GoogleRoadRoutingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['trip_routing.provider' => 'google', 'trip_routing.google_api_key' => 'google-test-key']);
        Http::preventStrayRequests();
    }

    private function points(): array
    {
        return [['lat' => 3.1, 'lng' => 101.1], ['lat' => 3.2, 'lng' => 101.2], ['lat' => 3.3, 'lng' => 101.3]];
    }

    private function location(array $point): array
    {
        return ['latLng' => ['latitude' => $point['lat'], 'longitude' => $point['lng']]];
    }

    private function body(int $count = 1): array
    {
        $points = $this->points();
        $legs = [];
        for ($i = 0; $i < $count; $i++) {
            $start = $this->location($points[$i]); $end = $this->location($points[$i + 1]);
            $legs[] = ['distanceMeters' => 1000, 'duration' => '120.5s',
                'startLocation' => $start, 'endLocation' => $end, 'steps' => [
                    ['distanceMeters' => 600, 'staticDuration' => '40s', 'startLocation' => $start,
                        'navigationInstruction' => ['maneuver' => 'DEPART', 'instructions' => 'Head north']],
                    ['distanceMeters' => 400, 'staticDuration' => '20s', 'startLocation' => $end,
                        'navigationInstruction' => ['maneuver' => 'TURN_RIGHT', 'instructions' => 'Turn right onto Jalan Test']],
                ]];
        }
        return ['routes' => [['distanceMeters' => 1000 * $count, 'duration' => (120.5 * $count).'s',
            'polyline' => ['encodedPolyline' => 'encoded-google-route'], 'legs' => $legs]]];
    }

    public function test_google_request_preserves_stops_and_uses_traffic_and_a_server_header_key(): void
    {
        Http::fake([GoogleRoadRouting::ENDPOINT => Http::response($this->body(2))]);
        $route = app(RoadRouting::class)->route($this->points());
        $this->assertSame('Google Routes', $route['provider']);
        $this->assertSame(241.0, $route['duration']);
        $this->assertSame('encoded-google-route', $route['geometry']);
        Http::assertSent(fn ($r) => $r->method() === 'POST' && $r->url() === GoogleRoadRouting::ENDPOINT
            && $r->hasHeader('X-Goog-Api-Key', 'google-test-key')
            && !str_contains($r->header('X-Goog-FieldMask')[0], '*')
            && $r['origin']['location']['latLng']['latitude'] === 3.1
            && $r['intermediates'][0]['location']['latLng']['latitude'] === 3.2
            && $r['destination']['location']['latLng']['latitude'] === 3.3
            && $r['travelMode'] === 'DRIVE' && $r['routingPreference'] === 'TRAFFIC_AWARE_OPTIMAL'
            && !str_contains($r->body(), 'google-test-key'));
    }

    public function test_step_time_totals_use_traffic_eta_and_actual_google_turn_text(): void
    {
        Http::fake(['*' => Http::response($this->body())]);
        $guidance = NavigationGuidance::fromRoute(app(RoadRouting::class)->route(array_slice($this->points(), 0, 2)));
        $this->assertNotNull($guidance);
        $steps = $guidance['legs'][0]['steps'];
        $this->assertEqualsWithDelta(120.5, array_sum(array_column($steps, 'duration_s')), 0.00001);
        $this->assertEqualsWithDelta(120.5 * 2 / 3, $steps[0]['duration_s'], 0.00001);
        $this->assertSame('Turn right onto Jalan Test', $steps[1]['instruction']);
        $this->assertSame('right', $steps[1]['modifier']);
        $this->assertSame('arrive', end($steps)['type']);
    }

    public function test_google_directions_are_requested_again_instead_of_using_the_osrm_cache(): void
    {
        Http::fake(['*' => Http::sequence()->push($this->body())->push($this->body())]);
        $routing = app(RoadRouting::class);
        $routing->route(array_slice($this->points(), 0, 2));
        $routing->route(array_slice($this->points(), 0, 2));
        Http::assertSentCount(2);
    }

    public function test_independently_rounded_route_and_leg_metrics_keep_valid_guidance(): void
    {
        $body = $this->body(2);
        // A few metres/seconds of provider rounding must not disable navigation.
        $body['routes'][0]['distanceMeters'] = 1996;
        $body['routes'][0]['duration'] = '238.5s';
        Http::fake(['*' => Http::response($body)]);
        $route = app(RoadRouting::class)->route($this->points());
        $guidance = NavigationGuidance::fromRoute($route);
        $this->assertNotNull($guidance);
        $this->assertSame(1996, $route['distance']);
        $this->assertSame(238.5, $route['duration']);
        $this->assertEqualsWithDelta(1996, array_sum(array_column($guidance['legs'], 'distance_m')), 0.00001);
        $this->assertEqualsWithDelta(238.5, array_sum(array_column($guidance['legs'], 'duration_s')), 0.00001);
        foreach ($guidance['legs'] as $leg) {
            $this->assertEqualsWithDelta($leg['distance_m'], array_sum(array_column($leg['steps'], 'distance_m')), 0.00001);
            $this->assertEqualsWithDelta($leg['duration_s'], array_sum(array_column($leg['steps'], 'duration_s')), 0.00001);
        }
    }

    public function test_no_google_road_has_a_validation_error_instead_of_a_fake_route(): void
    {
        Http::fake(['*' => Http::response(['routes' => []])]);
        $this->expectException(ValidationException::class);
        app(RoadRouting::class)->route(array_slice($this->points(), 0, 2));
    }

    public function test_missing_key_and_google_failure_never_expose_credentials_or_upstream_errors(): void
    {
        config(['trip_routing.google_api_key' => '']);
        try { app(RoadRouting::class)->route($this->points()); $this->fail('Missing key accepted'); }
        catch (RuntimeException $e) { $this->assertStringContainsString('not configured', $e->getMessage()); }
        Http::assertNothingSent();
        config(['trip_routing.google_api_key' => 'google-test-key']);
        Http::fake(['*' => Http::response(['error' => ['message' => 'private-upstream-error google-test-key']], 403)]);
        try { app(RoadRouting::class)->route($this->points()); $this->fail('Upstream rejection accepted'); }
        catch (RuntimeException $e) {
            $this->assertStringNotContainsString('google-test-key', $e->getMessage());
            $this->assertStringNotContainsString('private-upstream-error', $e->getMessage());
            $this->assertNull($e->getPrevious());
        }
        Http::assertSentCount(1); // No silent switch to another route provider.
    }

    public function test_charger_c_three_metre_rounding_difference_does_not_block_directions(): void
    {
        $body = $this->body();
        $body['routes'][0]['distanceMeters'] = 13160;
        $body['routes'][0]['duration'] = '1309s';
        $leg = &$body['routes'][0]['legs'][0];
        $leg['distanceMeters'] = 13163;
        $leg['duration'] = '1309s';
        $leg['steps'][0]['distanceMeters'] = 7898;
        $leg['steps'][1]['distanceMeters'] = 5265;
        unset($leg);
        Http::fake(['*' => Http::response($body)]);
        $route = app(RoadRouting::class)->route(array_slice($this->points(), 0, 2));
        $guidance = NavigationGuidance::fromRoute($route);
        $this->assertNotNull($guidance);
        $this->assertSame(13160, $route['distance']);
        $this->assertSame(1309.0, $route['duration']);
        $this->assertEqualsWithDelta(13160, $guidance['legs'][0]['distance_m'], 0.00001);
        $this->assertEqualsWithDelta(1309, $guidance['legs'][0]['duration_s'], 0.00001);
    }

    public function test_bad_geometry_time_and_distant_snapping_are_rejected(): void
    {
        $mutations = [
            fn ($b) => array_replace_recursive($b, ['routes' => [['duration' => '-1s']]]),
            fn ($b) => array_replace_recursive($b, ['routes' => [['polyline' => ['encodedPolyline' => '']]]]),
            fn ($b) => array_replace_recursive($b, ['routes' => [['legs' => [['duration' => '999s']]]]]),
            fn ($b) => array_replace_recursive($b, ['routes' => [['legs' => [['startLocation' => ['latLng' => ['latitude' => 4]]]]]]]),
            fn ($b) => [...$b, 'fallbackInfo' => ['routingMode' => 'FALLBACK_TRAFFIC_UNAWARE']],
        ];
        foreach ($mutations as $mutate) {
            Http::fake(['*' => Http::response($mutate($this->body()))]);
            try { app(RoadRouting::class)->route(array_slice($this->points(), 0, 2), 1000, 100); $this->fail('Invalid route accepted'); }
            catch (RuntimeException $e) { $this->assertStringNotContainsString('google-test-key', $e->getMessage()); }
        }
    }

    public function test_missing_turn_data_keeps_the_route_but_does_not_invent_instructions(): void
    {
        $body = $this->body(); unset($body['routes'][0]['legs'][0]['steps'][1]['navigationInstruction']);
        Http::fake(['*' => Http::response($body)]);
        $route = app(RoadRouting::class)->route(array_slice($this->points(), 0, 2));
        $this->assertSame(120.5, $route['duration']);
        $this->assertNull(NavigationGuidance::fromRoute($route));
    }

    public function test_google_uturn_and_single_step_roads_have_valid_arrival_guidance(): void
    {
        $body = $this->body();
        $body['routes'][0]['legs'][0]['steps'] = [[
            'distanceMeters' => 1000, 'staticDuration' => '60s', 'startLocation' => $this->location($this->points()[0]),
            'navigationInstruction' => ['maneuver' => 'UTURN_LEFT', 'instructions' => 'Make a U-turn'],
        ]];
        Http::fake(['*' => Http::response($body)]);
        $g = NavigationGuidance::fromRoute(app(RoadRouting::class)->route(array_slice($this->points(), 0, 2)));
        $this->assertNotNull($g);
        $this->assertSame('depart', $g['legs'][0]['steps'][0]['type']);
        $this->assertSame('uturn', $g['legs'][0]['steps'][1]['modifier']);
        $this->assertSame('Make a U-turn', $g['legs'][0]['steps'][1]['instruction']);
    }
}
