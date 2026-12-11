<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MemberResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // The '$this' variable refers to the Member model instance.
        // Relies on eager loading in the service layer to avoid N+1 performance issues.
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone_no' => $this->phone_no,
            'refer_code' => $this->refer_code,
            'status' => $this->status,
            'banned_until' => $this->banned_until,
            'created_at' => $this->created_at,

            'referrer_id' => $this->referrer_id,
            'referrer_name' => $this->referrer?->full_name, 
            'referrer_email' => $this->referrer?->email,     

            // --- Flattened Relationship Data ---
            // Use the null-safe operator (?->) to handle cases where relations might be missing.

            // Points Logic
            'accumulated_points' => $this->points?->accumulated_points ?? 0,
            'available_points' => $this->points?->available_points ?? 0,

            // Tier Logic
            // Returns the tier name for display and tier ID for edit forms.
            'tier_name' => $this->currentTier?->tier_name ?? 'Unknown',
            'membership_tier_id' => $this->currentTier?->membership_tier_id,

            // Plan Logic
            // Returns the plan name for display and plan ID for edit forms.
            'plan_name' => $this->latestPlanRecord?->plan_name ?? '-',
            'membership_plan_id' => $this->latestPlanRecord?->membership_plan_id,

            // Include Plan Dates if a plan exists
            'plan_start_date' => $this->latestPlanRecord?->start_date,
            'plan_end_date' => $this->latestPlanRecord?->end_date,
        ];
    }
}
