<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleBrandResource extends JsonResource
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
            'name' => $this->name,
            'logo_url' => $this->getLogoUrl(),
            'models_count' => $this->when(isset($this->models_count), $this->models_count),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    /**
     * Get logo URL - returns relative path for frontend proxy compatibility
     */
    private function getLogoUrl(): ?string
    {
        // Get the raw value from database (bypass accessor)
        $rawValue = $this->getRawOriginal('logo_url');
        
        if (!$rawValue) {
            return null;
        }

        // If it's already a full URL, extract the path part for frontend proxy
        if (filter_var($rawValue, FILTER_VALIDATE_URL)) {
            // Extract path from URL (e.g., /storage/vehicle-brands/logos/...)
            $parsedUrl = parse_url($rawValue);
            return $parsedUrl['path'] ?? $rawValue;
        }

        // If it's already a relative path starting with /storage, return as-is
        if (str_starts_with($rawValue, '/storage/') || str_starts_with($rawValue, '/')) {
            return $rawValue;
        }

        // If it's a storage path without /storage prefix, add it
        // The database stores paths like 'vehicle-brands/logos/...'
        if (!str_starts_with($rawValue, '/')) {
            return '/storage/' . ltrim($rawValue, '/');
        }

        return $rawValue;
    }
}

