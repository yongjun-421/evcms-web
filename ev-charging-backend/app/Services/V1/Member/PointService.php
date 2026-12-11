<?php

namespace App\Services\V1\Member;

use App\Models\MemberPoint;
use App\Models\PointHistory;
use App\Services\V1\MembershipTierService;
use Illuminate\Support\Facades\DB;

class PointService
{
    public function __construct(protected MembershipTierService $tierService) {}

    public function getBalance($memberId)
    {
        return MemberPoint::firstOrCreate(
            ['member_id' => $memberId],
            ['accumulated_points' => 0, 'available_points' => 0]
        );
    }

    public function earnPoints($memberId, int $amount, string $description)
    {
        return DB::transaction(function () use ($memberId, $amount, $description) {

            // 1. Update Points
            $balance = MemberPoint::firstOrCreate(
                ['member_id' => $memberId],
                ['accumulated_points' => 0, 'available_points' => 0]
            );

            $balance->increment('accumulated_points', $amount);
            $balance->increment('available_points', $amount);


            PointHistory::create([
                'member_id' => $memberId,
                'points'    => $amount,
                'description' => $description,
            ]);

            $newTotal = $balance->accumulated_points + $amount;

            $balance->refresh();

            $this->tierService->syncUserTier($memberId, $balance->accumulated_points);

            return $balance;
        });
    }

    public function redeemPoints($memberId, int $amount, string $description)
    {
        return DB::transaction(function () use ($memberId, $amount, $description) {
            $balance = MemberPoint::firstOrCreate(
                ['member_id' => $memberId],
                ['accumulated_points' => 0, 'available_points' => 0]
            );

            if ($balance->available_points < $amount) {
                throw new \Exception("Insufficient points");
            }

            // 1. Deduct Points
            $balance->decrement('available_points', $amount);

            // 2. Create History Record
            PointHistory::create([
                'member_id' => $memberId,
                'points' => -$amount, // Negative Value for display logic
                'description' => $description
            ]);

            return $balance;
        });
    }

    public function getPointHistory($memberId)
    {
        return PointHistory::where('member_id', $memberId)
            ->orderBy('created_at', 'desc')
            ->get();
    }
}
