<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Trip extends Model
{
    //
    protected $fillable = [
        'member_id',
        'vehicles_id',
        'start_battery_percent',
        'end_battery_percent',
        'target_battery_percent',
        'estimated_cost',
        'total_distance',
        'driving_time'
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function vehicle() {
        return $this->belongsTo(Vehicle::class, 'vehicles_id'); 
    }

    public function waypoints()
    {
        return $this->hasMany(Waypoint::class)->orderBy('sequence_order');
    }
}
