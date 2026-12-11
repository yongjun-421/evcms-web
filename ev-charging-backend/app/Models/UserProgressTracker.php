<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserProgressTracker extends Model
{
    use HasFactory;

    protected $fillable = [
        'member_id',
        'program_id',
        'progress_count',
        'target_count',
        'status',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function logs()
    {
        return $this->hasMany(ProgressContributionLog::class, 'user_progress_tracker_id');
    }
}
