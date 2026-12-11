<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OcppMessageLog extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'charge_point_id',
        'direction',
        'message_type',
        'payload',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'payload' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Indicates if the model should be timestamped.
     * Only created_at is needed, not updated_at.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that should be mutated to dates.
     * Since timestamps is false, we need to explicitly define created_at.
     *
     * @var array<int, string>
     */
    protected $dates = [
        'created_at',
    ];
}
