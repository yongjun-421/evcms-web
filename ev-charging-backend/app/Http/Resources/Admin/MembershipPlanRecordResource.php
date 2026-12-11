<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MembershipPlanRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'plan_name' => $this->plan_name,
            'price_paid' => (float) $this->price_paid,
            'point_rate' => (float) $this->point_rate,
            'extra_discount' => (float) $this->extra_discount,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,

            // Member Details
            'member_id' => $this->member_id,
            'username' => $this->member ? $this->member->full_name : 'Unknown Member',
            'email' => $this->member ? $this->member->email : null, 
        ];
    }
}
