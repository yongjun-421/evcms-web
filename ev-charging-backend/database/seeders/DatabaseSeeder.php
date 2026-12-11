<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\MembershipTier;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            FaqTableSeeder::class,
            StationsChargersSeeder::class,
            MembershipSeeder::class,
            MemberSeeder::class,
            NotificationSettingSeeder::class,
            VehicleSeeder::class,
            ReservationSeeder::class,
            ReviewSeeder::class,
            PromotionSeeder::class,
            AdminAuditLogSeeder::class,
        ]);


        $members = Member::all();
        $tiers = MembershipTier::all();
        $plans = MembershipPlan::all();

        // Loop through each member to create their associated data
        foreach ($members as $member) {
            // --- (Create Points Record) ---
            $accumulatedPoints = rand(0, 3000);
            $availablePoints = rand(0, $accumulatedPoints);

            $member->points()->create([
                'accumulated_points' => $accumulatedPoints,
                'available_points' => $availablePoints,
            ]);

            // Assigned Tier Based on Point
            $assignedTier = $tiers->firstWhere(function ($tier) use ($accumulatedPoints) {
                return $accumulatedPoints >= $tier->start_point && ($tier->end_point === null || $accumulatedPoints <= $tier->end_point);
            });

            if ($assignedTier) {
                $startDate = Carbon::now()->subMonths(rand(1, 6));
                $member->tierRecords()->create([
                    'membership_tier_id' => $assignedTier->id,
                    'tier_name' => $assignedTier->name,
                    'start_date' => $startDate,
                    'end_date' => null,
                    'created_at' => $startDate,
                ]);
            }


            // --- (Purchase Membership Plan) ---
            if ($plans->isNotEmpty()) {
                $purchasedPlan = $plans->random(); // Ramdom Plan
                $startDate = Carbon::now()->subDays(rand(0, 180))->startOfDay();

                $member->planRecords()->create([
                    'membership_plan_id' => $purchasedPlan->id,
                    'plan_name' => $purchasedPlan->name,
                    'price_paid' => $purchasedPlan->price,
                    'point_rate' => $purchasedPlan->point_rate,
                    'extra_discount' => $purchasedPlan->extra_discount,
                    'duration_in_days' => $purchasedPlan->duration_in_days,
                    'start_date' => $startDate,
                    'end_date' => $startDate->copy()->addDays($purchasedPlan->duration_in_days)->endOfDay(),
                    'created_at' => $startDate,
                ]);
            }

            // --- (Create Point Histories) ---
            $member->pointHistories()->create([
                'points' => rand(100, 500),
                'description' => 'Earned from charging session',
            ]);
            if ($availablePoints > 100) {
                $member->pointHistories()->create([
                    'points' => -rand(50, 100), // include positive (earn) and negative (deduct)
                    'description' => 'Redeemed for voucher',
                ]);
            }
        }
    }
}
