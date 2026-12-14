<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\OcpiChargingSession;
use App\Models\Member;
use App\Services\Ocpi\ChargingFlow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class RoamingSessionController extends Controller {
    public function queue(Request $request, \App\Services\Ocpi\ChargingQueue $queue, ChargingFlow $flow) {
        abort_unless($request->user() instanceof Member, 403);
        $flow->enabled();
        if ($request->isMethod('post')) {
            $data = $request->validate(['location_id' => 'required|uuid', 'connector_id' => 'required|string|size:64']);
            return response()->json(['data' => $queue->join($request->user(), $data['location_id'], $data['connector_id'])]);
        }
        $leave = $request->isMethod('delete') ? (int) $request->route('ticket') : null;
        $ticket = $queue->mine($request->user(), $leave);
        $missed = DB::table('missed_charging_turns')->where('member_id', $request->user()->id)
            ->orderBy('ticket_id')->first(['ticket_id', 'station', 'bay', 'passed_on']);
        return response()->json(['data' => $ticket, 'missed' => $missed]);
    }
    public function acknowledgeMissedTurn(Request $request, int $ticket) {
        abort_unless($request->user() instanceof Member, 403);
        DB::table('missed_charging_turns')->where('member_id', $request->user()->id)
            ->where('ticket_id', $ticket)->delete();
        return response()->noContent();
    }
    public function history(Request $r, ChargingFlow $flow) {
        abort_unless($r->user() instanceof Member, 403);
        $flow->enabled();
        $r->validate(['cursor' => 'sometimes|required|string|max:2048']);
        $cursor = null;
        if ($r->has('cursor')) {
            $data = json_decode(base64_decode(strtr($r->input('cursor'), '-_', '+/'), true) ?: '', true);
            abort_unless(is_array($data) && !\Illuminate\Support\Facades\Validator::make($data, [
                'id' => 'required|uuid', 'created_at' => 'required|string|max:40|date', '_pointsToNextItems' => 'required|boolean',
            ])->fails() && $data['_pointsToNextItems'] === true, 422, 'Invalid history cursor.');
            $cursor = new \Illuminate\Pagination\Cursor(['id' => $data['id'], 'created_at' => $data['created_at']], true);
        }
        $page = OcpiChargingSession::where('member_id', $r->user()->id)->where('status', 'completed')
            ->whereHas('partner', fn ($q) => $q->where('is_simulated', true))
            ->with('chargeRecord:id,ocpi_charging_session_id,external_id,breakdown')
            ->orderByDesc('created_at')->orderByDesc('id')->cursorPaginate(20, ['*'], 'cursor', $cursor);
        $items = $page->getCollection()->map(function ($s) use ($flow) {
            $record = $s->chargeRecord;
            return [...$flow->view($s), 'duration_seconds' => (int) floor(max(0,
                \Carbon\CarbonImmutable::parse($s->payload['end_date_time'])->getTimestampMs()
                - \Carbon\CarbonImmutable::parse($s->payload['start_date_time'])->getTimestampMs()) / 1000),
                'bill' => ['status' => $record ? 'ready' : ($s->pricing_snapshot ? 'pending' : 'unavailable'),
                    'currency' => $record ? $record->breakdown['currency'] : null,
                    'total' => $record ? $record->breakdown['total'] : null,
                    'record_id' => $record?->external_id]];
        });
        return response()->json(['data' => $items, 'next_cursor' => $page->nextCursor()?->encode()]);
    }
    public function dashboard(Request $r, ChargingFlow $flow, \App\Services\Ocpi\DemoDashboard $dashboard) {
        abort_unless($r->user() instanceof Member, 403);
        $flow->enabled();
        return response()->json(['data' => $dashboard->summary($r->user())]);
    }
    public function bill(Request $r, string $id, \App\Services\Ocpi\ChargeRecords $records) {
        abort_unless($r->user() instanceof Member, 403);
        $s = OcpiChargingSession::where('member_id', $r->user()->id)->findOrFail($id);
        return response()->json($records->bill($s));
    }
    public function payDemoBill(Request $r, string $id, \App\Services\Ocpi\ChargeRecords $records) {
        abort_unless($r->user() instanceof Member, 403);
        $session = OcpiChargingSession::where('member_id', $r->user()->id)->findOrFail($id);
        $data = $r->validate(['payment_method' => 'required|in:wallet', 'record_id' => 'required|string|max:39']);
        abort_unless($session->chargeRecord?->external_id === $data['record_id'], 409, 'Refresh the verified bill before paying.');
        return response()->json($records->payDemoBill($session));
    }
    public function index(Request $r, ChargingFlow $flow) {
        abort_unless($r->user() instanceof Member, 403);
        $flow->enabled();
        return response()->json(['data' => OcpiChargingSession::where('member_id', $r->user()->id)->latest()->limit(30)->get()->map(fn ($s) => $flow->view($s))]);
    }
    public function startWithRfid(Request $r, ChargingFlow $flow) {
        $member = $r->user();
        abort_unless($member instanceof Member, 403);
        $flow->enabled();
        $uid = $r->validate(['card_uid' => 'required|string|max:64'])['card_uid'];
        // Synthetic cards belong to the signed-in demo member.
        abort_if($uid === 'DEMO-BLOCKED-'.$member->id, 422, 'RFID declined: this demo card is disabled.');
        abort_unless($uid === 'DEMO-ACTIVE-'.$member->id, 422, 'RFID declined: this card is not registered to your account.');
        return $this->createSession($r, $flow, true);
    }
    public function start(Request $r, ChargingFlow $flow) {
        return $this->createSession($r, $flow, false);
    }
    private function createSession(Request $r, ChargingFlow $flow, bool $rfid) {
        abort_unless($r->user() instanceof Member, 403);
        $flow->enabled();
        $data = $r->validate(['location_id' => 'required|uuid', 'connector_id' => 'required|string|size:64',
            'vehicle_id' => 'required|integer|min:1', 'initial_soc' => 'sometimes|required|numeric|min:0|lt:100',
            'queue_ticket_id' => 'sometimes|required|integer|min:1',
            'target_soc' => 'sometimes|required|numeric|gt:0|lte:100',
            ...\App\Services\ChargingProximity::rules()], ['vehicle_id.required' => 'Please select a vehicle before starting charging.']);
        return response()->json(['data' => $flow->view($flow->start($r->user(), $data['location_id'], $data['connector_id'], (int) $data['vehicle_id'], $data['driver_location'], (float) ($data['initial_soc'] ?? 50), (float) ($data['target_soc'] ?? 100), $rfid, isset($data['queue_ticket_id']) ? (int) $data['queue_ticket_id'] : null))], 202);
    }
    public function show(Request $r, string $id, ChargingFlow $flow) {
        abort_unless($r->user() instanceof Member, 403);
        $flow->enabled();
        $s = OcpiChargingSession::where('member_id', $r->user()->id)->findOrFail($id);
        return response()->json(['data' => $flow->view($flow->refresh($s))]);
    }
    public function stop(Request $r, string $id, ChargingFlow $flow) {
        abort_unless($r->user() instanceof Member, 403);
        $flow->enabled();
        $s = OcpiChargingSession::where('member_id', $r->user()->id)->findOrFail($id);
        return response()->json(['data' => $flow->view($flow->stop($s))], 202);
    }
}

