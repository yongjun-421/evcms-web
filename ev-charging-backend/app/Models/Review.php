<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    //
    protected $fillable = [
        'member_id',
        'station_id',
        'rating',
        'comment',
    ];

    public function station()
    {
        return $this->belongsTo(Station::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
