<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaintenanceAttachment extends Model
{
    protected $fillable = [
        'maintenance_id',
        'file_name',
        'file_type',
        'file_url',
    ];
    
    // Relationships
    public function maintenance()
    {
        return $this->belongsTo(Maintenance::class);
    }
}
