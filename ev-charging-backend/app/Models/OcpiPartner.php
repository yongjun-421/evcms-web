<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OcpiPartner extends Model
{
    protected $guarded = ['id'];
    protected $hidden = ['incoming_token_hash', 'incoming_token', 'outgoing_token'];

    protected function casts(): array
    {
        return [
            'incoming_token' => 'encrypted', 'outgoing_token' => 'encrypted',
            'endpoints' => 'array', 'roles' => 'array',
            'bootstrap_expires_at' => 'datetime', 'connected_at' => 'datetime',
            'catalog_synced_at' => 'datetime', 'is_simulated' => 'boolean',
        ];
    }
}
