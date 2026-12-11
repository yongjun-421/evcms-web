<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class Reservation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'member_id',
        'charger_id',
        'date',
        'start_time',
        'end_time',
        'status',
        'cancellation_reason',
        'cancelled_at',
        'cancelled_by_admin_id',
    ];

    protected $casts = [
        'date' => 'date',
        'cancelled_at' => 'datetime',
    ];

    public function scopeUnreleased($query)
    {
        $now = now();
        return $query->whereNotIn('status',['cancelled','completed'])->where(function($query)use($now){
            $query->whereDate('date','>',$now->toDateString())->orWhere(function($query)use($now){
                $query->whereDate('date',$now->toDateString())->where('end_time','>',$now->format('H:i:s'));
            });
        });
    }
    // A charger remains locked for every booking time until its reservation is released.
    public static function hasOverlap($chargerId, $date, $startTime, $endTime)
    {
        return self::where('charger_id', $chargerId)->unreleased()->exists();
    }

    public static function hasOverlapButNotOwn($reservationId, $chargerId, $date, $startTime, $endTime)
    {
        return self::where('charger_id', $chargerId)->unreleased()->where('id','!=',$reservationId)->exists();
    }

    public static function getValidReservationForStart($chargerId, $userId)
    {
        $now = Carbon::now();
        $bufferTime = $now->copy()->addMinutes(15)->format('H:i:s');
        $currentTime = $now->format('H:i:s');
        $today = $now->format('Y-m-d');

        return self::where('charger_id', $chargerId)
            ->where('member_id', $userId)
            ->where('date', $today)
            ->where('status', '!=', 'cancelled')
            ->where('status', '!=', 'completed')
            ->where(function ($query) use ($currentTime, $bufferTime) {
                $query->where('start_time', '<=', $bufferTime)
                    ->where('end_time', '>', $currentTime);
            })
            ->first();
    }

    public static function getInProgressReservation($chargerId, $userId)
    {
        return self::where('charger_id', $chargerId)
            ->where('member_id', $userId)
            ->where('status', '=', 'ongoing')
            ->first();
    }

    // Relationships
    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function charger()
    {
        return $this->belongsTo(Charger::class);
    }

    public function cancelledByAdmin()
    {
        return $this->belongsTo(Admin::class, 'cancelled_by_admin_id');
    }

    // Scopes for filtering
    public function scopeUpcoming($query)
    {
        return $query->where('status', 'upcoming');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', 'ongoing');
    }

    // Scope for white labelling admin (only their stations)
    public function scopeForAdmin($query, $adminId)
    {
        return $query->whereHas('charger.station', function ($q) use ($adminId) {
            $q->where('admin_id', $adminId);
        });
    }

    // Accessor for formatted reservation ID
    public function getFormattedIdAttribute(): string
    {
        return 'R' . str_pad($this->id, 4, '0', STR_PAD_LEFT);
    }
}
