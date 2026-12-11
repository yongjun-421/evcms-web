<?php

namespace App\Services\V1\Member;

use App\Models\Member;
use App\Models\Voucher;
use App\Models\VoucherClaim;
use App\Models\VoucherEligibility;
use App\Services\V1\Member\PointService;
use App\Services\V1\MembershipPlanService;
use App\Services\V1\MembershipTierService;
use Illuminate\Support\Facades\DB;

class VoucherService
{
    public function __construct(
        protected MembershipPlanService $planService,
        protected MembershipTierService $tierService,
        protected PointService $pointService
    ) {}

    public function getAvailableVouchers($memberId)
    {
        $currentTier = $this->tierService->getTierForMember($memberId);
        $currentPlan = $this->planService->getPlanForMember($memberId);

        $tierId = $currentTier ? $currentTier->membership_tier_id : null;
        $planId = $currentPlan ? $currentPlan->membership_plan_id : null;

        $vouchers = Voucher::where('status', 'active')
            // Stock Check
            ->where(function ($q) {
                $q->whereNull('total_stock')
                    ->orWhere('stock_left', '>', 0);
            })
            // Date Check: Start Date
            ->where(function ($q) {
                $q->whereNull('start_date')
                    ->orWhere('start_date', '<=', now());
            })
            // Date Check: End Date
            ->where(function ($q) {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', now());
            })
            // Only Manual Claims
            ->whereIn('claim_type', ['Free Claim', 'By Points'])
            ->with(['eligibilities.tier', 'eligibilities.plan'])
            ->get();

        return $vouchers->filter(function ($voucher) use ($memberId, $tierId, $planId) {
            // Check A: Usage Limit
            $claimedCount = VoucherClaim::where('member_id', $memberId)
                ->where('voucher_id', $voucher->id)
                ->count();

            if ($claimedCount >= $voucher->usage_limit_per_user) {
                return false;
            }
            // Check B: Eligibility Rules
            // If no rules exist, it's open to everyone
            if ($voucher->eligibilities->isEmpty()) {
                return true;
            }
            // If rules exist, user must match AT LEAST ONE rule
            foreach ($voucher->eligibilities as $rule) {
                // 1. Match specific Member ID
                if ($rule->member_id && $rule->member_id == $memberId) return true;
                // 2. Match Tier
                if ($rule->membership_tier_id && $rule->membership_tier_id == $tierId) return true;
                // 3. Match Plan
                if ($rule->membership_plan_id && $rule->membership_plan_id == $planId) return true;
            }
            //  Rules existed but user matched none of them
            return false;
        })->values(); // Reset array keys for JSON response
    }

    public function getVoucherDetails($id)
    {
        return Voucher::where('id', $id)->first();
    }


    //All vouchers collected by member
    public function myVouchers($memberId)
    {
        return VoucherClaim::where('member_id', $memberId)
            ->with('voucher')->get();
    }

    //Active vouchers collected by member
    public function myActiveVouchers($memberId)
    {
        return VoucherClaim::where('member_id', $memberId)
            ->where('status', 'claimed')
            ->whereNull('redeemed_at')
            ->where('expiry_date', '>', now())
            ->orderBy('expiry_date', 'asc')
            ->get();
    }


    public function redeemVoucher($memberId, $voucherClaimId)
    {
        return DB::transaction(function () use ($memberId, $voucherClaimId) {
            $claim = VoucherClaim::where('id', $voucherClaimId)
                ->where('member_id', $memberId)
                ->lockForUpdate()
                ->first();

            if (!$claim) {
                throw new \Exception("Voucher not found in your wallet.");
            }
            if ($claim->status === 'redeemed' || $claim->redeemed_at !== null) {
                throw new \Exception("This voucher has already been used.");
            }

            if (now()->gt($claim->expiry_date)) {
                throw new \Exception("This voucher has expired.");
            }
            $claim->update([
                'status' => 'redeemed',
                'redeemed_at' => now(),
            ]);

            return $claim;
        });
    }

    public function claimVoucher($memberId, $voucherId)
    {
        return DB::transaction(function () use ($memberId, $voucherId) {
            $member = Member::with('points')->findOrFail($memberId);

            $voucher = Voucher::where('id', $voucherId)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if (!$voucher) {
                throw new \Exception('Voucher not found or inactive.');
            }

            //  Check if voucher is manual claim
            if ($voucher->claim_type === 'Automatic') {
                throw new \Exception('This voucher cannot be claimed manually.');
            }
            // Check Time
            if ($voucher->start_date && now()->lt($voucher->start_date)) {
                throw new \Exception('This voucher is not yet available for claim.');
            }
            if ($voucher->end_date && now()->gt($voucher->end_date)) {
                throw new \Exception('This voucher has expired.');
            }
            // Check Stock
            if ($voucher->total_stock !== null && $voucher->stock_left <= 0) {
                throw new \Exception('This voucher is out of stock.');
            }
            // Check Limits
            $count = VoucherClaim::where('voucher_id', $voucher->id)->where('member_id', $member->id)->count();
            if ($count >= $voucher->usage_limit_per_user) {
                throw new \Exception('You have reached the usage limit for this voucher.');
            }
            // Check Eligibility Rules
            $eligibilities = VoucherEligibility::where('voucher_id', $voucher->id)->get();
            if ($eligibilities->isNotEmpty()) {
                $isEligible = false;
                $currentTierRecord = $this->tierService->getTierForMember($member->id);
                $currentPlanRecord = $this->planService->getPlanForMember($member->id);
                foreach ($eligibilities as $eligibility) {
                    // Check Tier
                    foreach ($eligibilities as $eligibility) {
                        // Check Specific Member
                        if ($eligibility->member_id && $eligibility->member_id == $member->id) {
                            $isEligible = true;
                            break;
                        }
                        // Check Tier
                        if ($eligibility->membership_tier_id) {
                            if ($currentTierRecord && $currentTierRecord->membership_tier_id == $eligibility->membership_tier_id) {
                                $isEligible = true;
                                break;
                            }
                        }
                        // Check Plan
                        if ($eligibility->membership_plan_id) {
                            if ($currentPlanRecord && $currentPlanRecord->membership_plan_id == $eligibility->membership_plan_id) {
                                $isEligible = true;
                                break;
                            }
                        }
                    }
                    if (!$isEligible) {
                        throw new \Exception('You do not meet the eligibility requirements (Tier/Plan) for this voucher.');
                    }
                }
            }
            // Check Points & Deduct
            if ($voucher->claim_type === 'By Points') {
                $requiredPoints = $voucher->points_required;
                $wallet = $member->points;

                if (!$wallet || $wallet->available_points < $requiredPoints) {
                    throw new \Exception("Insufficient points. You need {$requiredPoints} points.");
                }
                // Deduct Points
                $this->pointService->redeemPoints(
                    $member->id,
                    $requiredPoints,
                    "Redeemed Voucher: {$voucher->name}"
                );
            }
            // Issue Voucher
            if ($voucher->total_stock !== null) {
                $voucher->decrement('stock_left');
            }

            $expiryDate = null;
            if ($voucher->valid_days_after_claim) {
                $expiryDate = now()->addDays($voucher->valid_days_after_claim);
            } elseif ($voucher->end_date) {
                $expiryDate = $voucher->end_date;
            } else {
                $expiryDate = now()->addYear();
            }

            $claim = VoucherClaim::create([
                'voucher_id' => $voucher->id,
                'member_id'  => $member->id,
                'status'     => 'claimed',
                'claimed_at' => now(),
                'expiry_date' => $expiryDate,

                // Snapshot fields (Copy from voucher )
                'claimed_voucher_code'   => $voucher->code,
                'claimed_voucher_name'   => $voucher->name,
                'claimed_description'    => $voucher->description,
                'claimed_terms'          => $voucher->terms,
                'claimed_claim_type'     => $voucher->claim_type,
                'claimed_discount_type'  => $voucher->discount_type,
                'claimed_discount_value' => $voucher->discount_value,
                'claimed_min_spend'      => $voucher->min_spend,
                'claimed_discount_cap'   => $voucher->discount_cap,
            ]);

            return $claim;
        });
    }
}
