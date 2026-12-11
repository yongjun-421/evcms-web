<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class VoucherTemplateResource extends JsonResource
{
  /**
   * Transform the resource into an array.
   * Formats the voucher model for API response, including computed status and targeting arrays.
   *
   * @return array<string, mixed>
   */
  public function toArray(Request $request): array
  {

    // 3. Tier & Plan Display Logic
    $tierDisplay = '-';
    $planDisplay = '-';

    if ($this->claim_type !== 'Automatic') {
      $tiers = $this->eligibilities->whereNotNull('membership_tier_id');
      $tierDisplay = $tiers->isNotEmpty() ? $tiers->map(fn($e) => $e->tier?->name)->filter()->join(', ') : '-';

      $plans = $this->eligibilities->whereNotNull('membership_plan_id');
      $planDisplay = $plans->isNotEmpty() ? $plans->map(fn($e) => $e->plan?->name)->filter()->join(', ') : '-';
    }


    return [
      'id' => $this->id,
      'name' => $this->name,
      'description' => $this->description,
      'terms' => $this->terms,

      // Core Settings
      'claim_type' => $this->claim_type,
      'points_required' => $this->points_required,

      // Discount
      'discount_type' => $this->discount_type,
      'discount_value' => (float) $this->discount_value, // Cast to float for JS math safety
      'min_spend' => (float) $this->min_spend,
      'discount_cap' => $this->discount_cap ? (float) $this->discount_cap : null,

      'usage_limit_per_user' => $this->usage_limit_per_user,
      'valid_days_after_claim' => $this->valid_days_after_claim,
      
      'created_at' => $this->created_at,

      'tier_display'  => $tierDisplay,
      'plan_display'  => $planDisplay,


      // --- Data Transformation for Frontend Checkboxes ---
      // Extracts IDs from the explicit foreign key columns.
      // filter() removes null values to return a clean array of IDs.

      'eligible_tiers' => $this->whenLoaded('eligibilities', function () {
        return $this->eligibilities
          ->pluck('membership_tier_id') // Pick the specific column
          ->filter()                    // Remove nulls
          ->values()                    // Reset keys
          ->all();
      }),

      'eligible_plans' => $this->whenLoaded('eligibilities', function () {
        return $this->eligibilities
          ->pluck('membership_plan_id')
          ->filter()
          ->values()
          ->all();
      }),

      // For Member Search display, map to objects with id and name.
      'specific_members' => $this->whenLoaded('eligibilities', function () {
        return $this->eligibilities
          ->whereNotNull('member_id') // Only rows where member_id is set
          ->map(function ($eligibility) {
            // Access the 'member' relationship defined in VoucherEligibility model
            return $eligibility->member ? [
              'id' => $eligibility->member->id,
              'full_name' => $eligibility->member->full_name
            ] : null;
          })
          ->filter()
          ->values()
          ->all();
      }),
    ];
  }
}
