<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MembershipTierRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 
            'tier_name' => $this->tier_name,
            'start_date' => $this->start_date, 
            'end_date' => $this->end_date,

            // Member Details 
            'member_id' => $this->member_id,
            'username' => $this->member ? $this->member->full_name : 'Unknown Member', // Handle soft-deleted/missing members safely
        ];
    }
}
