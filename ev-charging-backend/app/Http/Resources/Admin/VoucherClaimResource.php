<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class VoucherClaimResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // 1. Dynamic Status Calculation
        $displayStatus = strtoupper($this->status);
        if ($this->status === 'claimed' && Carbon::now()->gt($this->expiry_date)) {
            $displayStatus = 'EXPIRED';
        }

        // 2. Targeting & Dates (Fetch from original voucher if exists)
        $tierDisplay = '-';
        $planDisplay = '-';
        $orgStartDate = null;
        $orgEndDate = null;

        if ($this->voucher) {
            // Targeting
            $tiers = $this->voucher->eligibilities->whereNotNull('membership_tier_id');
            $tierDisplay = $tiers->isNotEmpty() ? $tiers->map(fn($e) => $e->tier?->name)->join(', ') : '-';

            $plans = $this->voucher->eligibilities->whereNotNull('membership_plan_id');
            $planDisplay = $plans->isNotEmpty() ? $plans->map(fn($e) => $e->plan?->name)->join(', ') : '-';

            // Original Campaign Dates
            $orgStartDate = $this->voucher->start_date;
            $orgEndDate = $this->voucher->end_date;
        }

        return [
            'id' => $this->id,
            'claim_id' => $this->id,

            // --- User Information ---
            'member_id' => $this->member_id,
            'member_name' => $this->member ? $this->member->full_name : 'Unknown',
            'member_email' => $this->member ? $this->member->email : '-',
            'member_phone' => $this->member ? $this->member->phone_no : '-',
            'member_tier' => $this->member?->currentTier?->tier_name ?? '-',
            'member_plan' => $this->member?->currentPlan?->plan_name ?? '-',

            // --- Claim Info ---
            'status' => $displayStatus,
            'claim_type' => $this->claimed_claim_type,
            'claim_date' => $this->claimed_at,
            'redeemed_date' => $this->redeemed_at,
            'expiry_date' => $this->expiry_date,

            // --- Voucher Information ---
            'voucher_code' => $this->claimed_voucher_code,
            'voucher_title' => $this->claimed_voucher_name,

            // Original Campaign Dates (from relation)
            'voucher_start_date' => $orgStartDate,
            'voucher_end_date' => $orgEndDate,

            // --- Details Object (Nested) ---
            'details' => [
                'description' => $this->claimed_description,
                'terms' => $this->claimed_terms,
                'discount_type' => $this->claimed_discount_type,
                'discount_value' => (float) $this->claimed_discount_value,
                'min_spend' => (float) $this->claimed_min_spend,
                'eligible_tiers' => $tierDisplay,
                'eligible_plans' => $planDisplay,
            ]
        ];
    }
}
