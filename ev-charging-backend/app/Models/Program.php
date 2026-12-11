<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Program extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reward_voucher_id',
        'name',
        'description',
        'status',
        'program_type', 
        'start_date',
        'end_date',
        'condition_type',
        'sessions_required',
        'users_required',
        'reward_issued_to',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];

    /**
     * Get the voucher that is awarded by this program.
     */
    public function rewardVoucher()
    {
        return $this->belongsTo(Voucher::class, 'reward_voucher_id');
    }

    /**
     * Get the user progress trackers associated with this program.
     */
    public function trackers()
    {
        return $this->hasMany(UserProgressTracker::class);
    }
}
