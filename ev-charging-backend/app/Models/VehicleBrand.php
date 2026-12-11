<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;

class VehicleBrand extends Model
{
    protected $fillable = [
        'name',
        'logo_url',
    ];

    public function models()
    {
        return $this->hasMany(VehicleModel::class, 'vehicle_brand_id');
    }

    /**
     * Accessor for logo_url - same pattern as Admin avatar_url
     * Uses Storage::disk('public')->url() to match the filesystem config
     */
    protected function logoUrl(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if ($value) {
                    // If it's already a full URL, return as-is
                    if (filter_var($value, FILTER_VALIDATE_URL)) {
                        return $value;
                    }
                    // Use public disk like Admin avatars use (avatars are in public disk)
                    return Storage::disk('public')->url($value);
                }
                return null;
            }
        );
    }
}
