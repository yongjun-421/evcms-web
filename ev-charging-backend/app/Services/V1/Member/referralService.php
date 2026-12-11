<?php

use App\Models\Member;
use App\Models\MemberPoint;
use App\Models\PointHistory; // Your PointHistory model
use Illuminate\Support\Facades\DB;

class referralService
{
    public function processReferralReward(Member $member, int $pointsEarnedByMember)
    {
        // 1. Check if this user has a referrer
        if (!$member->referrer_id) {
            return; // No referrer, nothing to do
        }

        // 2. Load the referrer
        $referrer = $member->referrer;


        if (!$referrer || $referrer->status !== 'Active') {
            return; // Referrer doesn't exist or is banned
        }

        // 3. Define Logic: How many points?
        // Option A: Percentage (e.g., Referrer gets 10% of what the user earned)
        $bonusPoints = ceil($pointsEarnedByMember * 0.10);

        // Option B: Fixed Amount (e.g., Referrer always gets 50 points)
        // $bonusPoints = 50;

        if ($bonusPoints <= 0) return;

        // 4. Save to DB (Use Transaction for safety)
        DB::transaction(function () use ($referrer, $bonusPoints, $member) {

            // A. Create History Record for the Referrer
            PointHistory::create([
                'member_id'   => $referrer->id,
                'points'      => $bonusPoints, // Positive value
                'description' => "Referral Bonus: " . $member->full_name . " completed a session",
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            // B. Update Referrer's Total Balance
            $referrerPoint = MemberPoint::firstOrCreate(
                ['member_id' => $referrer->id],
                ['accumulated_points' => 0, 'available_points' => 0] 
            );

            // Increment the CURRENT balance (spendable)
            $referrerPoint->increment('available_points', $bonusPoints);

            // Optional: Also increment LIFETIME stats if you track that
            $referrerPoint->increment('accumulated_points', $bonusPoints);
        });
    }
}
