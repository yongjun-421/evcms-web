<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleModelResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'vehicle_brand_id' => $this->vehicle_brand_id,
            'name' => $this->name,
            'year' => $this->year,
            'connector_type' => $this->connector_type,
            'battery_capacity' => (float) $this->battery_capacity,
            'image_url' => $this->getImageUrl(),
            'brand' => $this->whenLoaded('brand', function () {
                return [
                    'id' => $this->brand->id,
                    'name' => $this->brand->name,
                    'logo_url' => $this->brand->logo_url,
                ];
            }),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    /**
     * Get image URL - returns relative path for frontend proxy compatibility
     */
    private function getImageUrl(): ?string
    {
        // Get the raw value from database (bypass accessor)
        $rawValue = $this->getRawOriginal('image_url');
        
        if (!$rawValue) {
            return null;
        }

        // If it's already a full URL, extract the path part for frontend proxy
        if (filter_var($rawValue, FILTER_VALIDATE_URL)) {
            // Extract path from URL (e.g., /storage/vehicle-models/images/...)
            $parsedUrl = parse_url($rawValue);
            return $parsedUrl['path'] ?? $rawValue;
        }

        // If it's already a relative path starting with /storage, return as-is
        if (str_starts_with($rawValue, '/storage/') || str_starts_with($rawValue, '/')) {
            return $rawValue;
        }

        // If it's a storage path without /storage prefix, add it
        // The database stores paths like 'vehicle-models/images/...'
        if (!str_starts_with($rawValue, '/')) {
            return '/storage/' . ltrim($rawValue, '/');
        }

        return $rawValue;
    }
}

