<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MembershipPlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            // Combine duration value and unit for easy display (e.g., "30 days")
            // Or send them separately, let's send separately for flexibility.
            'duration_value' => $this->duration_value,
            'duration_unit' => $this->duration_unit,
            'duration_in_days' => $this->duration_in_days,
            'point_rate' => (float) $this->point_rate,
            'extra_discount' => (float) $this->extra_discount,
            'price' => (float) $this->price,
            'description' => $this->description,
            'status' => $this->status,

            // Conditionally include benefits (only when explicitly loaded)
            'benefits' => $this->whenLoaded('benefits', function () {
                return $this->benefits->pluck('benefit');
            }),
        ];
    }
}
