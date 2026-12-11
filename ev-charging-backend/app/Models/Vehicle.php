<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    //
    protected $fillable = [
        'member_id',
        'model_id',
        'license_plate',
        'is_default',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function model()
    {
        return $this->belongsTo(VehicleModel::class);
    }
}
