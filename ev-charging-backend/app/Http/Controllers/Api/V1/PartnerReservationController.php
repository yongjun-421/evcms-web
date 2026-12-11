<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\OcpiReservation;
use App\Services\Ocpi\ScheduledReservations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class PartnerReservationController extends Controller {
    public function availability(Request $r,ScheduledReservations $service) {
        $data=$r->validate(['location_id'=>'required|uuid']);
        return response()->json(['data'=>$service->availability($data['location_id'])]);
    }
    public function index(Request $r,ScheduledReservations $service) {
        $r->validate(['page'=>'sometimes|integer|min:1']);
        $page = OcpiReservation::where('member_id',$r->user()->id)
            ->orderByRaw("CASE WHEN status = 'scheduled' AND ends_at > ? THEN 0 ELSE 1 END",[now()->toIso8601String()])
            ->orderBy('starts_at')->orderBy('id')->paginate(20);
        return response()->json(['data'=>$page->getCollection()->map(fn($b)=>$service->view($b)), 'has_more'=>$page->hasMorePages()]);
    }
    public function show(Request $r,string $id,ScheduledReservations $service) { return response()->json(['data'=>$service->view($this->owned($r,$id))]); }
    public function store(Request $r,ScheduledReservations $service) {
        $data = $r->validate(['location_id'=>'required|uuid','connector_id'=>'nullable|required_without:vehicle_id|string|regex:/^[a-f0-9]{64}$/',
            'vehicle_id'=>'nullable|required_without:connector_id|integer|min:1',
            'starts_at'=>'required|date','ends_at'=>'required|date']);
        return response()->json(['data'=>$service->view($service->save($r->user(),$data))],201);
    }
    public function update(Request $r,string $id,ScheduledReservations $service) {
        $owned = $this->owned($r,$id);
        $data = $r->validate(['starts_at'=>'required|date','ends_at'=>'required|date']);
        return response()->json(['data'=>$service->view($service->save($r->user(),$data,$owned))]);
    }
    public function cancel(Request $r,string $id,ScheduledReservations $service) {
        $owned = $this->owned($r,$id);
        $booking = DB::transaction(function()use($owned){
            $booking = OcpiReservation::lockForUpdate()->findOrFail($owned->id);
            if ($booking->status === 'cancelled') return $booking;
            abort_if($booking->ends_at->lte(now()),409,'This booking has already finished.');
            $booking->update(['status'=>'cancelled']); return $booking;
        });
        return response()->json(['data'=>$service->view($booking)]);
    }
    private function owned(Request $r,string $id): OcpiReservation { return OcpiReservation::where('member_id',$r->user()->id)->findOrFail($id); }
}
