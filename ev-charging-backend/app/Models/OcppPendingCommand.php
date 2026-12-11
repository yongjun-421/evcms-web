<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OcppPendingCommand extends Model
{
    protected $fillable = [
        'charge_point_id',
        'command',
        'payload',
        'metadata',
        'message_id',
        'status',
        'response',
        'error',
    ];

    protected $casts = [
        'payload' => 'array',
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
