<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Maintenance extends Model
{
    protected $table = 'maintenances';
    
    protected $fillable = [
        'charger_id',
        'performed_by',
        'repair_type',
        'description',
        'cost',
        'status',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
    ];
    
    protected $casts = [
        'cost' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];
    
    // Relationships
    public function charger()
    {
        return $this->belongsTo(Charger::class);
    }
    
    public function attachments()
    {
        return $this->hasMany(MaintenanceAttachment::class);
    }
}
