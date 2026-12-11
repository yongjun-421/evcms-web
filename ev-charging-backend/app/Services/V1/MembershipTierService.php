<?php

namespace App\Services\V1;

use App\Models\MembershipTier;
use App\Models\MembershipTierRecord;


class MembershipTierService
{
    //
    public function getAllActiveTiers()
    {
        return MembershipTier::with('benefits')
            ->where('status', 'active')
            ->orderBy('start_point', 'asc')
            ->get();
    }

    //Get current tier for member
    public function getTierForMember($memberId)
    {
        $tierRecord = MembershipTierRecord::where('member_id', $memberId)
            ->current()
            ->with('tier')
            ->first();

        // New accounts may not have a tier yet, especially in a fresh database.
        return $tierRecord;
    }

    public function syncUserTier($memberId, $totalAccumulatedPoints)
    {
        $targetTier = MembershipTier::where('status', 'active')
            ->where('start_point', '<=', $totalAccumulatedPoints)
            ->where(function ($query) use ($totalAccumulatedPoints) {
                $query->where('end_point', '>=', $totalAccumulatedPoints)
                    ->orWhereNull('end_point');
            })
            ->orderBy('start_point', 'desc') 
            ->first();

        if (!$targetTier) return;

        // Check current tier
        $currentRecord = $this->getTierForMember($memberId);

        // If user is already on this tier, do nothing
        if ($currentRecord && $currentRecord->membership_tier_id === $targetTier->id) {
            return;
        }

        if ($currentRecord) {
            $currentRecord->update(['end_date' => now()]);
        }

        MembershipTierRecord::create([
            'member_id'          => $memberId,
            'membership_tier_id' => $targetTier->id,
            'tier_name'          => $targetTier->name,
            'start_date'         => now(),
        ]);

        return $targetTier;
    }
}
