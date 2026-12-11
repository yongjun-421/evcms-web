<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChargerData extends Model
{
    use HasFactory;

    protected $table = 'charger_data';

    protected $fillable = [
        'charger_id',
        'voltage',
        'temperature',
        'ambient_temp',
        'error_rate',
        'created_at'
    ];

    // Relationship to Parent
    public function charger()
    {
        return $this->belongsTo(Charger::class);
    }
}