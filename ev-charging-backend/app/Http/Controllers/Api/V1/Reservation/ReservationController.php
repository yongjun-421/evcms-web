<?php

namespace App\Http\Controllers\Api\V1\Reservation;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Reservation\StoreReservationRequest;
use App\Http\Requests\V1\Reservation\UpdateReservationRequest;
use App\Models\Reservation;
use App\Models\Charger;
use App\Models\Member;
use App\Services\V1\PushNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReservationController extends Controller
{
    public function availability(Request $request)
    {
        $data=$request->validate(['station_id'=>'required|integer|exists:stations,id']);
        $chargers=Charger::where('station_id',$data['station_id'])->pluck('id');
        $reserved=Reservation::whereIn('charger_id',$chargers)->unreleased()->distinct()->pluck('charger_id')->map(fn($id)=>(string)$id)->values();
        return response()->json(['data'=>['location_id'=>(string)$data['station_id'],'reserved_connector_ids'=>$reserved]]);
    }
    public function index()
    {
        $reservations = Reservation::with('charger.station')
            ->where('member_id', auth()->id())
            ->orderBy('date', 'desc')
            ->orderBy('start_time', 'desc')
            ->get();

        return response()->json([
            'message' => 'Retrived Reservations Successful',
            'data' => $reservations
        ], 200);
    }

    public function show($id)
    {
        // Fetch reservation with the nested relationships
        $reservation = Reservation::with('charger.station')
            ->where('member_id', auth()->id())
            ->find($id);

        if (!$reservation) {
            return response()->json(['message' => 'Reservation not found'], 404);
        }

        return response()->json([
            'message' => 'Retrieved successfully',
            'data' => $reservation
        ], 200);
    }

    public function store(StoreReservationRequest $request)
    {
        return DB::transaction(function()use($request){
        $data = $request->validated();
        $charger = Charger::with('station')->lockForUpdate()->find($data['charger_id']);
        $member = Member::find(auth()->id());
        $isToday = $data['date'] === now()->toDateString();
        if ($isToday) {
            if (now()->format('H:i:s') >= $data['start_time'] && !$charger->isAvailable()) {
                return response()->json(['message' => 'Charger is currently busy.'], 400);
            }
        }

        if (!$charger->station->isOpenAt($data['start_time'], $data['end_time'])) {
            return response()->json(['message' => 'Station is closed at this time.'], 400);
        }

        if (Reservation::hasOverlap($charger->id, $data['date'], $data['start_time'], $data['end_time'])) {
            return response()->json(['message' => 'This charger is reserved until its reservation ends or is cancelled. Choose another charger.'], 409);
        }

        $newReservation = Reservation::create([
            'member_id' => $member->id,
            'charger_id' => $data['charger_id'],
            'date' => $data['date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'status' => 'upcoming'
        ]);

        app(PushNotificationService::class)->sendReservationConfirmed(
            $member,
            'Your spot at ' . $charger->station->name . ' is confirmed for ' . $data['start_time'] . ' on ' . $data['date'] . '.'
        );

        return response()->json([
            'message' => 'Reservation Successful',
            'data' => $newReservation
        ], 201);
        });
    }

    public function update(UpdateReservationRequest $request, $id)
    {
        return DB::transaction(function()use($request,$id){
        $reservation = Reservation::where('member_id', auth()->id())->findOrFail($id);
        $data = $request->validated();

        $charger = Charger::with('station')->lockForUpdate()->find($reservation->charger->id);

        if (!$charger->station->isOpenAt($data['start_time'], $data['end_time'])) {
            return response()->json(['message' => 'Station is closed at this time.'], 400);
        }

        if (Reservation::hasOverlapButNotOwn($reservation->id, $charger->id, $data['date'], $data['start_time'], $data['end_time'])) {
            return response()->json(['message' => 'This charger is reserved until its reservation ends or is cancelled. Choose another charger.'], 409);
        }

        $reservation->update([
            'date' => $data['date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
        ]);

        return response()->json(['message' => 'Reservation updated successfully', 'data' => $reservation], 200);
        });
    }

    public function cancel($id)
    {
        $reservation = Reservation::where('member_id', auth()->id())->findOrFail($id);
        $charger = $reservation->charger;
        if ($charger->status === "reserved") {
            $charger->update(['status' => 'available']);
        }
        $reservation->update([
            'status' => 'cancelled',
            'cancellation_reason' => 'Cancel by Member'
        ]);
        return response()->json(['message' => 'Reservation cancelled'], 200);
    }
}
