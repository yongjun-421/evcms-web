<?php

namespace Database\Seeders;

use App\Models\MembershipPlan;
use App\Models\MembershipTier;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MembershipSeeder extends Seeder
{
    public function run(): void
    {
        // --- Create Membership Tiers ---
        $tiers = [
            ['name' => 'Bronze',  'color' => '#BAE491', 'start_point' => 0, 'end_point' => 999, 'discount_rate' => 1, 'description' => 'Basic tier for all new members', 'benefits' => ['Basic support', 'Standard charging speed']],
            ['name' => 'Silver',   'color' => '#83C971', 'start_point' => 1000, 'end_point' => 1999, 'discount_rate' => 3, 'description' => 'Rewarding frequent usage', 'benefits' => ['Priority support', 'Faster charging speed', 'Monthly report']],
            ['name' => 'Gold',  'color' => '#4CAF50', 'start_point' => 2000, 'end_point' => null, 'discount_rate' => 5, 'description' => 'Premium tier with top benefits', 'benefits' => ['24/7 dedicated support', 'Fastest charging speed', 'Free monthly car wash', 'Annual gift']],
        ];

        foreach ($tiers as $tierData) {
            $benefits = $tierData['benefits'];
            unset($tierData['benefits']);

            // Use the factory to create a Tier, overriding with the specific values defined in our array.
            $tier = MembershipTier::factory()->create($tierData);

            // Loop and create the associated Benefit records for this Tier.
            foreach ($benefits as $benefit) {
                $tier->benefits()->create(['benefit' => $benefit]);
            }
        }

        MembershipTier::factory()->create([
            'name' => 'Platinum',
            'start_point' => 5000,
            'end_point' => 6000,
            'discount_rate' => 10,
            'description' => 'This tier is created specifically for API testing purposes.',
            'status' => 'inactive'
        ]);

        MembershipTier::factory()->create([
            'name' => 'Diamond',
            'start_point' => 6000,
            'end_point' => 7000,
            'discount_rate' => 10,
            'description' => 'This tier is created specifically for API testing purposes.',
            'status' => 'inactive'
        ]);

        // --- Create Membership Plans ---
        $plans = [
            ['name' => 'Monthly', 'price' => 50, 'duration_value' => 1, 'duration_unit' => 'month', 'point_rate' => 1.2, 'extra_discount' => 1, 'description' => 'Basic monthly access', 'benefits' => ['Basic monthly access']],
            ['name' => 'Quarterly', 'price' => 100, 'duration_value' => 3, 'duration_unit' => 'month', 'point_rate' => 1.5, 'extra_discount' => 3, 'description' => 'Save more for 3-month use', 'benefits' => ['Save more for 3-month use', 'Priority customer support']],
            ['name' => 'Half-Year', 'price' => 200, 'duration_value' => 6, 'duration_unit' => 'month', 'point_rate' => 1.5, 'extra_discount' => 5, 'description' => 'Half-year plan with bonus', 'benefits' => ['Half-year plan with bonus points', 'Priority customer support']],
            ['name' => 'Annual', 'price' => 400, 'duration_value' => 1, 'duration_unit' => 'year', 'point_rate' => 1.8, 'extra_discount' => 5, 'description' => 'Best value yearly plan', 'benefits' => ['Best value yearly plan', 'Premium support', 'Annual gift']],
        ];

        foreach ($plans as $planData) {
            $benefits = $planData['benefits'];
            unset($planData['benefits']);

            // Calculate the total days based on the duration unit.
            $planData['duration_in_days'] = match ($planData['duration_unit']) {
                'day' => $planData['duration_value'],
                'month' => $planData['duration_value'] * 30,
                'year' => $planData['duration_value'] * 365,
                default => 0,
            };

            $plan = MembershipPlan::factory()->create($planData);

            foreach ($benefits as $benefit) {
                $plan->benefits()->create(['benefit' => $benefit]);
            }
        }
    }
}
