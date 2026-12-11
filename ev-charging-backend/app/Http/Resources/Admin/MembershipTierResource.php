<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MembershipTierResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {

        // $this represents the current MembershipTier Model instance being processed.
        return [
            'id' => $this->id,
            'name' => $this->name,
            'color' => $this->color,
            'start_point' => $this->start_point,
            'end_point' => $this->end_point,
            'discount_rate' => (float) $this->discount_rate,
            'description' => $this->description,
            'status' => $this->status,
            'is_deleted' => $this->deleted_at !== null,
            'benefits' => $this->whenLoaded('benefits', function () {
                return $this->benefits->pluck('benefit');
            }),
        ];
    }
}
