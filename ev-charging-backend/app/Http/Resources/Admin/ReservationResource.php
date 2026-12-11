<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservationResource extends JsonResource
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
            'formatted_id' => $this->formatted_id,
            'member' => [
                'id' => $this->member->id,
                'full_name' => $this->member->full_name,
                'email' => $this->member->email,
            ],
            'station' => [
                'id' => $this->charger->station->id,
                'name' => $this->charger->station->name,
                'address' => $this->charger->station->address,
            ],
            'charger' => [
                'id' => $this->charger->id,
                'connector_type' => $this->charger->connector_type,
                'power_output' => $this->charger->power_output,
            ],
            'date' => $this->date,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'status' => $this->status,
            'cancellation_reason' => $this->cancellation_reason,
            'cancelled_at' => $this->cancelled_at,
            'cancelled_by_admin' => $this->when($this->cancelled_by_admin_id, [
                'id' => $this->cancelledByAdmin?->id,
                'full_name' => $this->cancelledByAdmin?->full_name,
            ]),
            'created_at' => $this->created_at,
        ];
    }
}
