<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;

class VehicleModel extends Model
{
    //
    protected $fillable = [
        'vehicle_brand_id',
        'name',
        'year',
        'image_url',
        'connector_type',
        'battery_capacity',
    ];

    public function brand()
    {
        return $this->belongsTo(VehicleBrand::class, 'vehicle_brand_id');
    }

    public function vehicles()
    {
        return $this->hasMany(Vehicle::class, 'model_id');
    }

    /**
     * Accessor for image_url - same pattern as VehicleBrand logo_url
     * Uses Storage::disk('public')->url() to match the filesystem config
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if ($value) {
                    // If it's already a full URL, return as-is
                    if (filter_var($value, FILTER_VALIDATE_URL)) {
                        return $value;
                    }
                    // Use public disk like VehicleBrand logos use
                    return Storage::disk('public')->url($value);
                }
                return null;
            }
        );
    }
}
