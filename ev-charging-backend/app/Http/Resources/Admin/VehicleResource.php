<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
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
            'license_plate' => $this->license_plate,
            'is_default' => (bool) $this->is_default,
            'member' => $this->whenLoaded('member', function () {
                return [
                    'id' => $this->member->id,
                    'full_name' => $this->member->full_name,
                    'email' => $this->member->email,
                    'phone_no' => $this->member->phone_no,
                ];
            }),
            'model' => $this->whenLoaded('model', function () {
                return [
                    'id' => $this->model->id,
                    'name' => $this->model->name,
                    'year' => $this->model->year,
                    'connector_type' => $this->model->connector_type,
                    'battery_capacity' => (float) $this->model->battery_capacity,
                    'image_url' => $this->model->image_url,
                    'brand' => $this->model->brand ? [
                        'id' => $this->model->brand->id,
                        'name' => $this->model->brand->name,
                        'logo_url' => $this->model->brand->logo_url,
                    ] : null,
                ];
            }),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

