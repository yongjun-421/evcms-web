<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Services\ChargingRecords;
use Illuminate\Http\Request;
class ChargingRecordsController extends Controller {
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
