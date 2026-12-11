<?php
// Actual HTTP smoke test. Only a temporary member and simulated charger are used.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!app()->environment('local') || !config('ocpi.enabled')) throw new RuntimeException('Local demo only');
use App\Models\{Member, OcpiPartner, OcpiCatalogObject, OcpiChargingSession};
use App\Services\Ocpi\{CatalogSync, MobileCatalog};
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

$p = OcpiPartner::where('country_code', 'MY')->where('party_id', 'SIM')->where('is_simulated', true)->firstOrFail();
if ($p->allowed_origin !== 'http://127.0.0.1:9000') throw new RuntimeException('Expected loopback partner');
if (!app(CatalogSync::class)->sync($p)) throw new RuntimeException('Catalog refresh failed');
$row = OcpiCatalogObject::where('ocpi_partner_id', $p->id)->where('kind', 'locations')->where('external_id', 'DEMO-PARK')->firstOrFail();
$connector = app(MobileCatalog::class)->location($row)['connectors'][0];
$scenarioFile = base_path('.local/ocpi-charging-scenario.json');
$original = is_file($scenarioFile) ? file_get_contents($scenarioFile) : null;
$member = Member::create(['full_name' => 'OCPI smoke test', 'phone_no' => '', 'refer_code' => Str::random(8), 'status' => 'active', 'email' => Str::uuid().'@example.test', 'password' => password_hash(Str::random(40), PASSWORD_BCRYPT)]);
$brand = \App\Models\VehicleBrand::create(['name' => 'OCPI verification '.Str::uuid()]);
$model = \App\Models\VehicleModel::create(['vehicle_brand_id' => $brand->id, 'name' => 'Temporary test EV',
    'year' => 2026, 'connector_type' => 'Type 2', 'battery_capacity' => 60]);
$vehicle = \App\Models\Vehicle::create(['member_id' => $member->id, 'model_id' => $model->id, 'license_plate' => 'OCPI TEST', 'is_default' => true]);
$token = $member->createToken('local-ocpi-verification')->plainTextToken;
$client = Http::withToken($token)->acceptJson()->timeout(25);
$base = 'http://127.0.0.1:8000/api/mobile/roaming/sessions';
$sessionId = null;
$driverLocation = fn () => ['latitude' => (float) $row->payload['coordinates']['latitude'],
    'longitude' => (float) $row->payload['coordinates']['longitude'], 'accuracy' => 5, 'timestamp' => now()->getTimestampMs()];
$expect = function ($value, $label) { if (!$value) throw new RuntimeException($label); echo "PASS: $label\n"; };
$poll = function ($target) use ($client, $base, &$sessionId) {
    for ($i = 0; $i < 15; $i++) {
        $r = $client->get($base.'/'.$sessionId);
        if (!$r->successful()) throw new RuntimeException('Session read failed: '.$r->status());
        $data = $r->json('data');
        if ($data['status'] === $target) return $data;
        usleep(800000);
    }
    throw new RuntimeException('Timed out waiting for '.$target);
};
try {
    file_put_contents($scenarioFile, '{}');
    $start = $client->post($base, ['location_id' => $row->id, 'connector_id' => $connector['id'], 'vehicle_id' => $vehicle->id, 'driver_location' => $driverLocation()]);
    $expect($start->status() === 202, 'Mobile start command accepted');
    $sessionId = $start->json('data.id');
    $duplicate = $client->post($base, ['location_id' => $row->id, 'connector_id' => $connector['id'], 'vehicle_id' => $vehicle->id, 'driver_location' => $driverLocation()]);
    $expect($duplicate->status() === 409, 'Duplicate start prevented');
    $active = $poll('active');
    $expect($active['vehicle_id'] === $vehicle->id && $active['license_plate'] === 'OCPI TEST', 'Selected vehicle is retained in the active charging session');
    $dashboardUrl = 'http://127.0.0.1:8000/api/mobile/roaming/dashboard';
    $expect($client->get($dashboardUrl)->json('data.completed_sessions') === 0, 'Active demo session is excluded from completed totals');
    $historyUrl = 'http://127.0.0.1:8000/api/mobile/roaming/history';
    $expect($client->get($historyUrl)->json('data') === [], 'Active session is excluded from charging history');
    $appDashboardUrl = 'http://127.0.0.1:8000/api/mobile/charging/dashboard';
    $appHistoryUrl = 'http://127.0.0.1:8000/api/mobile/charging/history';
    $expect($client->get($appDashboardUrl)->json('data.completed_sessions') === 0
        && $client->get($appHistoryUrl)->json('data') === [], 'Active session is excluded from combined app totals and history');
    $expect($active['connector'] === 'Type 2 · Bay-1 / 1', 'Selected connector preserved through OCPI');
    usleep(1200000);
    $next = $poll('active');
    $expect($next['kwh'] > $active['kwh'], 'Simulated meter readings increase');
    file_put_contents($scenarioFile, '{"offline":true}');
    $outage = $client->get($base.'/'.$sessionId)->json('data');
    $expect($outage['status'] === 'active' && $outage['warning'] && $outage['kwh'] === $next['kwh'], 'Partner outage preserves readings with warning');
    file_put_contents($scenarioFile, '{}');
    $stop = $client->post($base.'/'.$sessionId.'/stop', []);
    $expect($stop->status() === 202, 'Mobile stop command accepted');
    $done = $poll('completed');
    $expect($done['ended_at'] && $done['kwh'] >= $next['kwh'], 'Completed summary retains energy and end time');
    $totals = $client->get($dashboardUrl)->json('data');
    $expect($totals['completed_sessions'] === 1 && abs($totals['total_energy_kwh'] - $done['kwh']) < 0.0000001
        && $totals['total_charging_seconds'] > 0 && $totals['total_cost'] === null && $totals['pending_bills'] === 1,
        'Dashboard includes completed time and energy while final cost is pending');
    $saved = $client->get($base)->json('data');
    $expect(count($saved) === 1 && $saved[0]['id'] === $sessionId, 'Session survives reopening the list');
    $record = OcpiChargingSession::findOrFail($sessionId);
    // Session polling and CommandResult delivery are independent; either can arrive first.
    for ($i = 0; $i < 15 && $record->command_result === null; $i++) {
        usleep(400000); $record->refresh();
    }
    $expect($record->command_result === 'ACCEPTED', 'Authenticated asynchronous stop result received');
    file_put_contents($scenarioFile, '{"withholdCdr":true}');
    $expect($client->get($base.'/'.$sessionId.'/bill')->json('status') === 'pending', 'Delayed final record is shown as pending');
    file_put_contents($scenarioFile, '{"cdrOffline":true}');
    $expect($client->get($base.'/'.$sessionId.'/bill')->json('status') === 'unavailable', 'Billing outage does not invent a total');
    file_put_contents($scenarioFile, '{}');
    $bill = $client->get($base.'/'.$sessionId.'/bill')->json();
    $expect($bill['status'] === 'ready' && $bill['data']['currency'] === 'MYR' && count($bill['data']['lines']) > 0, 'Final OCPI record verified and bill saved');
    file_put_contents($scenarioFile, '{"cdrOffline":true}');
    $cached = $client->get($base.'/'.$sessionId.'/bill')->json();
    $expect($cached === $bill, 'Saved bill remains available during a provider outage');
    $totals = $client->get($dashboardUrl)->json('data');
    $expect($totals['billed_sessions'] === 1 && $totals['pending_bills'] === 0 && $totals['total_cost'] === $bill['data']['total'],
        'Dashboard cost matches the verified final bill, including during provider outage');
    $history = $client->get($historyUrl)->json('data');
    $expect(count($history) === 1 && $history[0]['id'] === $sessionId && $history[0]['bill']['status'] === 'ready'
        && $history[0]['bill']['total'] === $bill['data']['total'] && $history[0]['connector'] === $done['connector'],
        'Charging history retains the selected connector and verified bill during provider outage');
    $appTotals = $client->get($appDashboardUrl)->json('data');
    $appHistory = $client->get($appHistoryUrl)->json('data');
    $expect($appTotals['completed_sessions'] === 1 && $appTotals['simulated_sessions'] === 1
        && $appTotals['total_cost'] === $bill['data']['total']
        && abs($appTotals['total_energy_kwh'] - $done['kwh']) < 0.0000001,
        'Completed simulation appears once in normal app totals with the verified cost and energy');
    $expect(count($appHistory) === 1 && $appHistory[0]['id'] === 'ocpi:'.$sessionId
        && $appHistory[0]['is_simulated'] === true && $appHistory[0]['bill']['total'] === $bill['data']['total']
        && $appHistory[0]['license_plate'] === 'OCPI TEST',
        'Normal app history includes the simulated session without duplicating it');
    $detail = $client->get($appHistoryUrl.'/ocpi/'.$sessionId);
    $expect($detail->successful() && $detail->json('data.id') === $appHistory[0]['id'],
        'Combined history detail reopens the same saved charging record');
} finally {
    file_put_contents($scenarioFile, '{}');
    if ($sessionId) {
        $record = OcpiChargingSession::find($sessionId);
        if ($record && !in_array($record->status, ['completed', 'failed'])) {
            try { $active = $poll('active'); $client->post($base.'/'.$sessionId.'/stop', []); $poll('completed'); }
            catch (Throwable $error) { echo "Verification session is still pending; retained for recovery.\n"; }
        }
    }
    $open = OcpiChargingSession::where('member_id', $member->id)->whereNotIn('status', ['completed', 'failed'])->exists();
    if (!$open) {
        \App\Models\OcpiChargeRecord::whereIn('ocpi_charging_session_id', OcpiChargingSession::where('member_id', $member->id)->select('id'))->delete();
        OcpiChargingSession::where('member_id', $member->id)->delete();
        $member->tokens()->delete(); $member->forceDelete();
        $model->delete(); $brand->delete();
        echo "Temporary verification account and completed backend session removed.\n";
    }
    if ($original === null) { if (is_file($scenarioFile)) unlink($scenarioFile); }
    else file_put_contents($scenarioFile, $original);
    app(CatalogSync::class)->sync($p);
}
