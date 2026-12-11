<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class VoucherResource extends JsonResource
{
  /**
   * Transform the resource into an array.
   * Formats the voucher model for API response, including computed status and targeting arrays.
   *
   * @return array<string, mixed>
   */
  public function toArray(Request $request): array
  {
    // 1. Status Calculation
    // If the voucher is technically active but the end date has passed, 
    // the frontend should display it as 'Expired'.
    $displayStatus = $this->status;
    if ($this->status === 'active' && $this->end_date && Carbon::now()->gt($this->end_date)) {
      $displayStatus = 'expired';
    }

    // 2. Stock Display Logic
    // Format: "50/100" or "Unlimited"
    $stockDisplay = $this->total_stock === null
      ? 'Unlimited'
      : "{$this->stock_left}/{$this->total_stock}";

    // 3. Tier & Plan Display Logic
    // Logic: If no eligibility rules are found in the database, display '-' (None).

    // Tiers
    $tiers = $this->eligibilities->whereNotNull('membership_tier_id');
    $tierDisplay = $tiers->isNotEmpty()
      ? $tiers->map(fn($e) => $e->tier?->name)->filter()->join(', ')
      : '-';

    // Plans
    $plans = $this->eligibilities->whereNotNull('membership_plan_id');
    $planDisplay = $plans->isNotEmpty()
      ? $plans->map(fn($e) => $e->plan?->name)->filter()->join(', ')
      : '-';

    return [
      'id' => $this->id,
      'code' => $this->code,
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

      // Inventory
      'total_stock' => $this->total_stock, // Null means unlimited
      'stock_left' => $this->stock_left,
      'usage_limit_per_user' => $this->usage_limit_per_user,

      // Dates
      'start_date' => $this->start_date,
      'end_date' => $this->end_date,
      'valid_days_after_claim' => $this->valid_days_after_claim,

      'status' => $displayStatus,
      'created_at' => $this->created_at,

      'stock_display' => $stockDisplay,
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
