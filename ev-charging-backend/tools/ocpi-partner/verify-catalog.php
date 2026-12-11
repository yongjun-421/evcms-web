<?php

// Run from the backend directory after starting Laravel and the Node simulator.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!app()->environment('local') || !config('ocpi.enabled')) throw new RuntimeException('Local demo only');
$partner = App\Models\OcpiPartner::where('country_code', 'MY')->where('party_id', 'SIM')
    ->where('role', 'CPO')->where('is_simulated', true)->firstOrFail();
if ($partner->allowed_origin !== 'http://127.0.0.1:9000') throw new RuntimeException('Expected loopback simulator');
$sync = app(App\Services\Ocpi\CatalogSync::class);
$mobile = app(App\Services\Ocpi\MobileCatalog::class);
$scenarioFile = base_path('.local/ocpi-catalog-scenario.json');
$original = is_file($scenarioFile) ? file_get_contents($scenarioFile) : null;
$expect = function ($condition, $label) { if (!$condition) throw new RuntimeException($label); echo "PASS: $label\n"; };
$scenario = function (array $data) use ($scenarioFile) { file_put_contents($scenarioFile, json_encode((object) $data)); };
$location = function () use ($partner, $mobile) {
    $row = App\Models\OcpiCatalogObject::where('ocpi_partner_id', $partner->id)->where('kind', 'locations')
        ->where('external_id', 'DEMO-HUB')->firstOrFail();
    return $mobile->location($row);
};
try {
    $scenario([]);
    $expect($sync->sync($partner), 'Authenticated paginated Locations and Tariffs exchange');
    $first = $location();
    $expect(count($first['connectors']) === 3 && $first['is_simulated'], 'Mobile connector mapping and simulation label');
    $id = $first['id'];
    $scenario(['price' => 0.75, 'status' => 'OUTOFORDER']);
    $expect($sync->sync($partner), 'Changed partner prices/status received');
    $changed = $location();
    $expect($changed['id'] === $id && $changed['connectors'][0]['availability'] === 'unavailable'
        && $changed['connectors'][0]['tariffs'][0]['elements'][0]['rates'][0]['price'] === 0.75, 'Stable identity with updated price and availability');
    $scenario(['offline' => true]);
    $expect(!$sync->sync($partner), 'Unavailable partner rejected');
    $cached = $location();
    $expect($cached['stale'] && $cached['connectors'][0]['tariffs'][0]['elements'][0]['rates'][0]['price'] === 0.75, 'Previous prices retained with stale warning');
    $scenario(['removeTariff' => 'DC-STANDARD']);
    $expect($sync->sync($partner), 'Removed tariff synchronized');
    $missing = $location();
    $expect($missing['connectors'][0]['tariffs'] === [] && $missing['connectors'][0]['pricing_warning'], 'Missing pricing is not presented as free charging');
} finally {
    if ($original === null) { if (is_file($scenarioFile)) unlink($scenarioFile); }
    else file_put_contents($scenarioFile, $original);
    if (!$sync->sync($partner)) throw new RuntimeException('Could not restore original simulator catalog');
    file_put_contents(base_path('.local/ocpi-mobile-snapshot.json'), json_encode($location(), JSON_PRETTY_PRINT));
    echo "Original simulator scenario restored; normalized mobile response saved in ignored .local storage.\n";
}
