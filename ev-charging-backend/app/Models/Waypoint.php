<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Waypoint extends Model
{
    //
    protected $fillable = [
        'trip_id',
        'station_id',
        'ocpi_location_id',
        'sequence_order',
        'name',
        'latitude',
        'longitude',
    ];

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }
    public function station()
    {
        return $this->hasOne(Station::class);
    }
}
