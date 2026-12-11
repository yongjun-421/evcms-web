<?php
namespace App\Http\Controllers\Ocpi;
use App\Http\Controllers\Controller;
use App\Models\{OcpiChargingSession, OcpiPartner};
use App\Services\Ocpi\{ChargingFlow, OcpiResponse};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class CommandResultController extends Controller {
    public function receive(Request $r, string $id, ChargingFlow $flow) {
        return DB::transaction(function () use ($r, $id, $flow) {
            $authenticated = $r->attributes->get('ocpi_partner');
            $p = OcpiPartner::lockForUpdate()->findOrFail($authenticated->id);
            if ($p->status !== 'connected' || $p->incoming_token_hash !== $authenticated->incoming_token_hash)
                return OcpiResponse::make(null, 2000, 'Invalid credentials', 401);
            $s = OcpiChargingSession::where('ocpi_partner_id', $p->id)->where('command_id', $id)->first();
            if (!$s) return OcpiResponse::make(null, 2003, 'Unknown command', 404);
            $result = $r->input('result');
            if (!in_array($result, ['ACCEPTED', 'CANCELED_RESERVATION', 'EVSE_OCCUPIED', 'EVSE_INOPERATIVE', 'FAILED', 'NOT_SUPPORTED', 'REJECTED', 'TIMEOUT', 'UNKNOWN_RESERVATION'], true))
                return OcpiResponse::make(null, 2001, 'Invalid command result', 400);
            $flow->result($s->id, $id, $result);
            return OcpiResponse::make();
        });
    }
}

