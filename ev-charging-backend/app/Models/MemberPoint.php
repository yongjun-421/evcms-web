<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemberPoint extends Model
{
    use HasFactory;

    protected $fillable = [
        'member_id',
        'accumulated_points',
        'available_points',
    ];

    /**
     * A points record belongs to one member (inverse one-to-one).
     */
    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
