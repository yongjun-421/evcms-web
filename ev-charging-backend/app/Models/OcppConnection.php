<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OcppConnection extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'charge_point_id',
        'status',
        'last_seen',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'last_seen' => 'datetime',
    ];

    /**
     * Get the charger associated with this OCPP connection.
     */
    public function charger()
    {
        return $this->belongsTo(Charger::class, 'charge_point_id', 'charge_point_id');
    }
}
