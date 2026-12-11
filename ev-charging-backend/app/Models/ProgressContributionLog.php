<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProgressContributionLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'user_progress_tracker_id',
        'event_timestamp',
        'member_id',
        'charging_session_id',
    ];

    protected $casts = [
        'event_timestamp' => 'datetime',
    ];

    public function tracker()
    {
        return $this->belongsTo(UserProgressTracker::class, 'user_progress_tracker_id');
    }

    /**
     * Get the member who contributed (e.g., the referee).
     */
    public function member()
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    /**
     * Get the charging session that contributed.
     */
    public function chargingSession()
    {
        return $this->belongsTo(ChargingSession::class, 'charging_session_id');
    }
}
