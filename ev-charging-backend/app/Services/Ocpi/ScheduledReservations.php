<?php
namespace App\Services\Ocpi;
use App\Models\{Member,Vehicle,OcpiReservation,OcpiCatalogObject};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Future appointments are an application-level simulation, not OCPI RESERVE_NOW.
class ScheduledReservations {
    public function save(Member $member, array $data, ?OcpiReservation $existing = null): OcpiReservation {
        abort_unless(config('ocpi.enabled') && app()->environment(['local','testing']),404);
        $start = CarbonImmutable::parse($data['starts_at'])->utc()->startOfSecond();
        $end = CarbonImmutable::parse($data['ends_at'])->utc()->startOfSecond();
        if ($start->lte(now()) || $start->gt(now()->addDays(90)) || $end->diffInSeconds($start,true) < 900
            || $end->diffInSeconds($start,true) > 14400 || $end->lte($start)) {
            throw ValidationException::withMessages(['starts_at'=>'Choose a future booking within 90 days, lasting 15 minutes to 4 hours.']);
        }
        return DB::transaction(function () use ($member,$data,$existing,$start,$end) {
            Member::whereKey($member->id)->lockForUpdate()->firstOrFail();
            $row = OcpiCatalogObject::with('partner')->where('kind','locations')->lockForUpdate()->findOrFail($existing?->location_id ?? $data['location_id']);
            $catalog = app(MobileCatalog::class);
            abort_unless($row->partner->is_simulated && $catalog->visible($row),422,'This charger does not support simulated bookings.');
            abort_if($catalog->freshness($row->partner)['stale'],409,'Refresh provider information before booking.');
            $vehicle = null;
            if (!$existing && !empty($data['vehicle_id'])) {
                $vehicle = Vehicle::with('model.brand')->where('member_id',$member->id)->lockForUpdate()->find($data['vehicle_id']);
                abort_unless($vehicle,422,'Choose one of your saved vehicles.');
                $prior = OcpiReservation::where('member_id',$member->id)->where('location_id',$row->id)->where('status','scheduled')
                    ->where('starts_at',$start->toIso8601String())->where('ends_at',$end->toIso8601String())
                    ->where('snapshot->vehicle_id',$vehicle->id)
                    ->when(!empty($data['connector_id']),fn($query)=>$query->where('connector_key',$data['connector_id']))->first();
                if ($prior) return $prior;
            }
            $key = $existing?->connector_key ?? ($data['connector_id'] ?? ($vehicle ? $this->assign($row,$vehicle,$start,$end) : null));
            $chosen = null;
            foreach ($row->payload['evses'] as $evse) foreach ($evse['connectors'] as $connector) {
                if ($catalog->connectorKey($row,$evse['uid'],$connector['id']) === $key) {
                    $chosen = $evse;
                    if ($vehicle) abort_unless(in_array($connector['standard'],$this->standards($vehicle),true),422,'This charger type is not compatible with your selected vehicle. Choose another type.');
                }
            }
            abort_unless($chosen && in_array($chosen['status'],['AVAILABLE','CHARGING'],true),409,'This connector cannot be booked.');
            if ($existing) {
                $existing = OcpiReservation::where('member_id',$member->id)->lockForUpdate()->findOrFail($existing->id);
                abort_unless($existing->status === 'scheduled' && $existing->starts_at->gt(now()),409,'Only a future scheduled booking can be edited.');
            }
            abort_if(app(ChargingQueue::class)->hasLine($row, $chosen['uid']), 409, 'Drivers are waiting for this bay. Choose another charger.');
            $overlap = OcpiReservation::where('location_id',$row->id)->where('evse_uid',$chosen['uid'])
                ->unreleased()
                ->when($existing,fn($q)=>$q->whereKeyNot($existing->id))->first();
            if ($overlap && !$existing && $overlap->member_id === $member->id && $overlap->connector_key === $key
                && $overlap->starts_at->equalTo($start) && $overlap->ends_at->equalTo($end)) return $overlap;
            abort_if($overlap,409,'This charger is reserved until its reservation ends or is cancelled. Choose another charger.');
            $display = collect($catalog->location($row)['connectors'])->firstWhere('id',$key);
            $values = ['starts_at'=>$start,'ends_at'=>$end];
            if ($existing) { $existing->update($values); return $existing->fresh(); }
            return OcpiReservation::create($values + ['member_id'=>$member->id,'location_id'=>$row->id,
                'evse_uid'=>$chosen['uid'],'connector_key'=>$key,'status'=>'scheduled',
                'snapshot'=>['station'=>$catalog->summary($row),'connector'=>$display['standard'].' · '.$display['label'],
                    ...($vehicle ? ['vehicle_id'=>$vehicle->id,'vehicle'=>trim(($vehicle->model?->brand?->name ?? '').' '.($vehicle->model?->name ?? 'Vehicle')),
                        'license_plate'=>$vehicle->license_plate] : [])]]);
        });
    }
    private function standards(Vehicle $vehicle): array {
        $type = preg_replace('/[^a-z0-9]/','',strtolower($vehicle->model?->connector_type ?? ''));
        $standards = match ($type) {
            'ccs','ccs2','combo2','iec62196t2combo' => ['IEC_62196_T2_COMBO','IEC_62196_T2'],
            'type2','iec62196t2' => ['IEC_62196_T2'], 'chademo' => ['CHADEMO'], default => [],
        };
        abort_unless($standards,422,'The connector requirement for this vehicle is unavailable. Update its vehicle model before reserving.');
        return $standards;
    }
    private function assign(OcpiCatalogObject $row, Vehicle $vehicle, CarbonImmutable $start, CarbonImmutable $end): string {
        $standards = $this->standards($vehicle);
        $candidates = [];
        foreach ($row->payload['evses'] as $evse) {
            if (!in_array($evse['status'],['AVAILABLE','CHARGING'],true)) continue;
            foreach ($evse['connectors'] as $connector) {
                $rank = array_search($connector['standard'],$standards,true);
                if ($rank !== false) $candidates[] = ['evse'=>$evse,'connector'=>$connector,'rank'=>$rank];
            }
        }
        usort($candidates,fn($a,$b)=>$a['rank'] <=> $b['rank']);
        foreach ($candidates as $candidate) {
            $uid = $candidate['evse']['uid'];
            $overlap = OcpiReservation::where('location_id',$row->id)->where('evse_uid',$uid)->unreleased()->exists();
            if (!$overlap && !app(ChargingQueue::class)->hasLine($row, $uid)) return app(MobileCatalog::class)->connectorKey($row,$uid,$candidate['connector']['id']);
        }
        abort(409,'No compatible unreserved charger is available. Choose another charger or wait for a reservation to be released.');
    }
    public function availability(string $locationId): array {
        abort_unless(config('ocpi.enabled') && app()->environment(['local','testing']),404);
        $row = OcpiCatalogObject::with('partner')->where('kind','locations')->findOrFail($locationId);
        $catalog = app(MobileCatalog::class);
        abort_unless($row->partner->is_simulated && $catalog->visible($row),422,'This charger does not support simulated bookings.');
        $reserved = OcpiReservation::where('location_id',$row->id)->unreleased()->pluck('evse_uid')->all();
        $keys = [];
        foreach ($row->payload['evses'] as $evse) if (in_array($evse['uid'],$reserved,true)) {
            foreach ($evse['connectors'] as $connector) $keys[] = $catalog->connectorKey($row,$evse['uid'],$connector['id']);
        }
        return ['location_id'=>$row->id,'reserved_connector_ids'=>array_values(array_unique($keys))];
    }
    public function view(OcpiReservation $booking): array {
        $state = $booking->status === 'cancelled' ? 'cancelled' : ($booking->ends_at->lte(now()) ? 'finished' : ($booking->starts_at->lte(now()) ? 'active' : 'scheduled'));
        return ['id'=>$booking->id,'location_id'=>$booking->location_id,'connector_id'=>$booking->connector_key,
            'station'=>$booking->snapshot['station'],'connector'=>$booking->snapshot['connector'],
            'vehicle_id'=>$booking->snapshot['vehicle_id'] ?? null,'vehicle'=>$booking->snapshot['vehicle'] ?? null,
            'license_plate'=>$booking->snapshot['license_plate'] ?? null,
            'starts_at'=>$booking->starts_at->toIso8601String(),'ends_at'=>$booking->ends_at->toIso8601String(),
            'status'=>$state,'is_simulated'=>true,'can_cancel'=>in_array($state,['scheduled','active']), 'can_edit'=>$state === 'scheduled'];
    }
}
