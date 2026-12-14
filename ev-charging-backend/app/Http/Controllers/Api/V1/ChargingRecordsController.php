<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Services\ChargingRecords;
use Illuminate\Http\Request;
class ChargingRecordsController extends Controller {
    public function budget(Request $r) {
        abort_unless($r->user() instanceof Member, 403);
        $data = $r->validate(['limit_cents' => 'required|integer|min:1|max:99999999']);
        \Illuminate\Support\Facades\DB::table('charging_budgets')->upsert([
            ['member_id' => $r->user()->id, 'limit_cents' => $data['limit_cents']]
        ], ['member_id'], ['limit_cents']);
        return response()->json(['limit_cents' => (int) $data['limit_cents']]);
    }
    public function dashboard(Request $r, ChargingRecords $records) {
        abort_unless($r->user() instanceof Member, 403);
        return response()->json(['data' => $records->dashboard($r->user())]);
    }
    public function history(Request $r, ChargingRecords $records) {
        abort_unless($r->user() instanceof Member, 403);
        $r->validate(['cursor' => 'sometimes|required|string|max:2048']);
        return response()->json($records->history($r->user(), $r->input('cursor')));
    }
    public function show(Request $r, string $source, string $id, ChargingRecords $records) {
        abort_unless($r->user() instanceof Member, 403);
        abort_unless(($source === 'local' && ctype_digit($id)) || ($source === 'ocpi' && \Illuminate\Support\Str::isUuid($id)), 404);
        return response()->json(['data' => $records->detail($r->user(), $source, $id)]);
    }
}
