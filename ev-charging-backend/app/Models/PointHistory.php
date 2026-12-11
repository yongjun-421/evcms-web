<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PointHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'member_id',
        'points',
        'description',
    ];

    /**
     * A point history record belongs to one member (inverse one-to-many).
     */
    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
