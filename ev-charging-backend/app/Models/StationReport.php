<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StationReport extends Model
{
    //
    protected $table = 'station_reports';
    protected $fillable = [
        'member_id',
        'station_id',
        'reason',
        'description',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function station()
    {
        return $this->belongsTo(Station::class);
    }
}
