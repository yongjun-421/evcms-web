<?php

namespace Database\Seeders;

use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\MembershipTier;
use App\Models\Program;
use App\Models\ProgressContributionLog;
use App\Models\UserProgressTracker;
use App\Models\Voucher;
use App\Models\VoucherClaim;
use App\Models\VoucherTemplate;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PromotionSeeder extends Seeder
{
  /**
   * Run the promotion database seeds.
   */
  public function run(): void
  {
    // 1. Retrieve Prerequisite Data
    $members = Member::all();
    $charger = Charger::first();

    if ($members->count() < 15) {
      $this->command->info('Not enough members. Please seed members first (MemberSeeder).');
      return;
    }

    $goldTier = MembershipTier::where('name', 'Gold')->first();
    $silverTier = MembershipTier::where('name', 'Silver')->first();
    $bronzeTier = MembershipTier::where('name', 'Bronze')->first();
    $annualPlan = MembershipPlan::where('name', 'Annual')->first();
    $allTiers = MembershipTier::all();
    $allPlans = MembershipPlan::all();

    // ==========================================
    // PART A: Templates
    // ==========================================
    VoucherTemplate::factory()->create(['name' => 'Standard RM10 Off', 'claim_type' => 'Free Claim', 'discount_type' => 'fixed', 'discount_value' => 10, 'min_spend' => 20]);
    VoucherTemplate::factory()->create(['name' => '15% Off Welcome', 'claim_type' => 'Automatic', 'discount_type' => 'percentage', 'discount_value' => 15, 'discount_cap' => 10]);
    VoucherTemplate::factory()->create(['name' => 'Points Redemption (500pts)', 'claim_type' => 'By Points', 'points_required' => 500, 'discount_type' => 'fixed', 'discount_value' => 5]);

    // ==========================================
    // PART B: Vouchers
    // ==========================================
    $pubVoucher = Voucher::factory()->create(['name' => 'Mid-Year Sale RM10', 'code' => 'MIDSALE', 'claim_type' => 'Free Claim', 'discount_type' => 'fixed', 'discount_value' => 10, 'total_stock' => 1000, 'stock_left' => 850, 'status' => 'active']);
    if ($goldTier) $pubVoucher->eligibilities()->create(['membership_tier_id' => $goldTier->id]);
    if ($silverTier) $pubVoucher->eligibilities()->create(['membership_tier_id' => $silverTier->id]);
    if ($bronzeTier) $pubVoucher->eligibilities()->create(['membership_tier_id' => $bronzeTier->id]);
    


    $vipVoucher = Voucher::factory()->create(['name' => 'VIP Exclusive 20% Off', 'code' => 'VIP20OFF', 'claim_type' => 'Free Claim', 'discount_type' => 'percentage', 'discount_value' => 20, 'total_stock' => 100, 'stock_left' => 95, 'status' => 'active']);
    if ($goldTier) $vipVoucher->eligibilities()->create(['membership_tier_id' => $goldTier->id]);
    if ($silverTier) $vipVoucher->eligibilities()->create(['membership_tier_id' => $silverTier->id]);

    $planVoucher = Voucher::factory()->create(['name' => 'Annual Renewal Bonus', 'code' => 'ANNUAL24', 'claim_type' => 'Free Claim', 'discount_type' => 'fixed', 'discount_value' => 50, 'status' => 'active']);
    if ($annualPlan) $planVoucher->eligibilities()->create(['membership_plan_id' => $annualPlan->id]);

    $apologyVoucher = Voucher::factory()->create(['name' => 'System Apology Voucher', 'code' => 'SORRY50', 'claim_type' => 'Free Claim', 'discount_type' => 'fixed', 'discount_value' => 50, 'status' => 'active']);
    foreach ($members->random(3) as $target) $apologyVoucher->eligibilities()->create(['member_id' => $target->id]);

    $pointsVoucher = Voucher::factory()->create(['name' => 'Coffee Reward', 'code' => 'COFFEE5', 'claim_type' => 'By Points', 'points_required' => 200, 'discount_type' => 'fixed', 'discount_value' => 5, 'status' => 'active']);
    foreach ($allPlans as $plan) $pointsVoucher->eligibilities()->create(['membership_plan_id' => $plan->id]);

    // Automatic Vouchers
    $referralVoucher = Voucher::factory()->create(['name' => 'Referral Bonus RM5', 'code' => 'REF5', 'claim_type' => 'Automatic', 'discount_type' => 'fixed', 'discount_value' => 5, 'total_stock' => null, 'status' => 'active']);
    $chargingVoucher = Voucher::factory()->create(['name' => 'Power User Reward', 'code' => 'POWER10', 'claim_type' => 'Automatic', 'discount_type' => 'fixed', 'discount_value' => 10, 'status' => 'active']);
    $welcomeVoucher = Voucher::factory()->create(['name' => 'New Member Welcome', 'code' => 'WELCOME', 'claim_type' => 'Automatic', 'discount_type' => 'fixed', 'discount_value' => 8, 'status' => 'active']);

    // ==========================================
    // PART C: Programs
    // ==========================================
    $progReferral = Program::factory()->create([
      'name' => 'Referral Drive Q3',
      'program_type' => 'referral',
      'status' => 'active',
      'condition_type' => 'ON_X_REGISTRATIONS',
      'users_required' => 3,
      'reward_issued_to' => 'referrer',
      'reward_voucher_id' => $referralVoucher->id,
    ]);

    $progCharging = Program::factory()->create([
      'name' => 'Loyalty Charge Challenge',
      'program_type' => 'personal',
      'status' => 'active',
      'condition_type' => 'ON_X_CHARGES',
      'sessions_required' => 5,
      'reward_issued_to' => 'target_user',
      'reward_voucher_id' => $chargingVoucher->id,
    ]);

    Program::factory()->create([
      'name' => 'Welcome Gift',
      'program_type' => 'personal',
      'status' => 'active',
      'condition_type' => 'ON_REGISTRATION',
      'reward_issued_to' => 'target_user',
      'reward_voucher_id' => $welcomeVoucher->id,
    ]);

    // ==========================================
    // PART D: History (Claims & Trackers)
    // ==========================================

    // --- 1. Voucher Claims (Random history) ---
    foreach ($members->take(15) as $index => $member) {
      if (rand(0, 1)) $this->createClaimSnapshot($member, $pubVoucher, 'claimed', now()->subDays(rand(1, 5)));
      if ($index % 3 == 0) $this->createClaimSnapshot($member, $pointsVoucher, 'redeemed', now()->subDays(15), now()->subDays(2));
      if ($index == 4) {
        $expiredVoucher = Voucher::factory()->create(['valid_days_after_claim' => 5, 'name' => 'Old Promo']);
        $this->createClaimSnapshot($member, $expiredVoucher, 'claimed', now()->subDays(10));
      }
    }

    // --- 2. TRACKER SIMULATIONS (5 Scenarios) ---

    // SCENARIO 1: Referral - In Progress (2/3)
    $userA = $members[0];
    $this->createReferralTracker($userA, $progReferral, 2, [$members[1], $members[2]]);

    // SCENARIO 2: Charging - Completed (5/5) -> Rewarded
    if ($charger) {
      $userB = $members[3];
      $this->createChargingTracker($userB, $progCharging, 5, $charger, 'rewarded');
      $this->createClaimSnapshot($userB, $chargingVoucher, 'claimed', now()->subDays(2));
    }

    // SCENARIO 3: Charging - Just Started (1/5) -> In Progress
    if ($charger) {
      $userC = $members[4];
      $this->createChargingTracker($userC, $progCharging, 1, $charger, 'in_progress');
    }

    // SCENARIO 4: Charging - Almost Done (4/5) -> In Progress
    if ($charger) {
      $userD = $members[5];
      $this->createChargingTracker($userD, $progCharging, 4, $charger, 'in_progress');
    }

    // SCENARIO 5: Referral - Completed (3/3) -> Rewarded
    $userE = $members[6];
    $refereesForE = [$members[7], $members[8], $members[9]];
    $this->createReferralTracker($userE, $progReferral, 3, $refereesForE, 'rewarded');
    $this->createClaimSnapshot($userE, $referralVoucher, 'claimed', now()->subHour());

    // ==========================================
    // SCENARIO 6: BROKEN PROGRAMS (For UI Warning Test)
    // ==========================================

    // Case A: Voucher Out of Stock
    $emptyVoucher = Voucher::factory()->create([
      'name' => 'Limited Edition Gift',
      'code' => 'EMPTY00',
      'claim_type' => 'Automatic',
      'total_stock' => 10,
      'stock_left' => 0, // Out of Stock
      'status' => 'active'
    ]);

    Program::factory()->create([
      'name' => 'Campaign with Empty Stock',
      'program_type' => 'personal',
      'status' => 'active',
      'condition_type' => 'ON_FIRST_CHARGE',
      'reward_voucher_id' => $emptyVoucher->id,
    ]);

    // Case B: Voucher Inactive
    $inactiveVoucher = Voucher::factory()->create([
      'name' => 'Deprecated Reward',
      'code' => 'OLDREW',
      'claim_type' => 'Automatic',
      'total_stock' => 1000,
      'stock_left' => 1000,
      'status' => 'inactive' // Manually disabled
    ]);

    Program::factory()->create([
      'name' => 'Campaign with Inactive Voucher',
      'program_type' => 'referral',
      'status' => 'active',
      'condition_type' => 'ON_X_REGISTRATIONS',
      'users_required' => 1,
      'reward_voucher_id' => $inactiveVoucher->id,
    ]);

    // ==========================================
    // SCENARIO 7: COMPLETED BUT NOT REWARDED (System Glitch / Out of Stock)
    // ==========================================
    // User F has referred enough people, but the voucher wasn't issued yet.
    $userF = $members[10]; 
    $refereesForF = [$members[11], $members[12], $members[13]];

    // Create Tracker with 'completed' status (NOT 'rewarded')
    $failedRewardTracker = UserProgressTracker::create([
      'member_id' => $userF->id,
      'program_id' => $progReferral->id,
      'progress_count' => 3, // Met the target
      'target_count' => 3,
      'status' => 'completed', 
      'created_at' => now()->subDays(5),
      'updated_at' => now()->subHours(2),
    ]);

    // Log contributions
    foreach ($refereesForF as $index => $referee) {
      $referee->update(['referrer_id' => $userF->id]);
      ProgressContributionLog::create([
        'user_progress_tracker_id' => $failedRewardTracker->id,
        'event_timestamp' => now()->subDays(3 - $index),
        'member_id' => $referee->id,
      ]);
    }



    // ==========================================
    // SCENARIO 8: COMPLEX BATCH REWARD (RETRY TEST)
    // ==========================================
    // Goal: Test if 'retryReward' correctly issues 6 vouchers (1 to referrer + 5 to referees).
    // Condition: Refer 5 Users. Reward: Both. Status: Completed (Not Rewarded).

    // 1. Create a Specific Program for this test
    $batchVoucher = Voucher::factory()->create([
      'name' => 'Mega Referral Bonus',
      'code' => 'MEGA5',
      'claim_type' => 'Automatic',
      'total_stock' => 100,
      'stock_left' => 100, // Plenty of stock
      'status' => 'active'
    ]);

    $progBatch = Program::factory()->create([
      'name' => 'Mega Referral Campaign (Both)',
      'program_type' => 'referral',
      'status' => 'active',
      'condition_type' => 'ON_X_REGISTRATIONS',
      'users_required' => 5,
      'reward_issued_to' => 'both', 
      'reward_voucher_id' => $batchVoucher->id,
    ]);

    // 2. Select Actors
    $referrerUser = $members[15]; // Pick a fresh user
    // Pick 5 referees
    $referees = [$members[16], $members[17], $members[18], $members[19], $members[20]];

    // 3. Create Tracker (Completed but NOT Rewarded)
    $batchTracker = UserProgressTracker::create([
      'member_id' => $referrerUser->id,
      'program_id' => $progBatch->id,
      'progress_count' => 5, // Met Target
      'target_count' => 5,
      'status' => 'completed', 
      'created_at' => now()->subDays(10),
      'updated_at' => now()->subHour(),
    ]);

    // 4. Create Logs & Link Referrers
    foreach ($referees as $index => $referee) {
      $referee->update(['referrer_id' => $referrerUser->id]);

      ProgressContributionLog::create([
        'user_progress_tracker_id' => $batchTracker->id,
        'event_timestamp' => now()->subDays(5 - $index),
        'member_id' => $referee->id,
      ]);
    }


    // ==========================================
    // SCENARIO 9: INSTANT REWARD TRACKER (Welcome Gift)
    // ==========================================
    // User G registered and got the Welcome Gift instantly.
    $userG = $members[14];
    $welcomeProgram = Program::where('condition_type', 'ON_REGISTRATION')->first();

    if ($welcomeProgram) {
      $welcomeTracker = UserProgressTracker::create([
        'member_id' => $userG->id,
        'program_id' => $welcomeProgram->id,
        'progress_count' => 1,
        'target_count' => 1, // Target is 1
        'status' => 'rewarded',
        'created_at' => now()->subDays(2),
        'updated_at' => now()->subDays(2),
      ]);

      // Log the registration event
      ProgressContributionLog::create([
        'user_progress_tracker_id' => $welcomeTracker->id,
        'event_timestamp' => now()->subDays(2),
        'member_id' => $userG->id, // Self contribution
      ]);

      // Generate the claim
      $this->createClaimSnapshot($userG, $welcomeVoucher, 'claimed', now()->subDays(2));
    }
  }

  // --- Helper Functions ---

  private function createReferralTracker($user, $program, $count, $referees, $status = 'in_progress')
  {
    $tracker = UserProgressTracker::create([
      'member_id' => $user->id,
      'program_id' => $program->id,
      'progress_count' => $count,
      'target_count' => $program->users_required,
      'status' => $status,
      'created_at' => now()->subDays(10),
      'updated_at' => now()->subHours(1),
    ]);

    foreach ($referees as $index => $referee) {
      $referee->update(['referrer_id' => $user->id]);
      ProgressContributionLog::create([
        'user_progress_tracker_id' => $tracker->id,
        'event_timestamp' => now()->subDays(5 - $index),
        'member_id' => $referee->id, // Explicit FK
      ]);
    }
  }

  private function createChargingTracker($user, $program, $count, $charger, $status)
  {
    $tracker = UserProgressTracker::create([
      'member_id' => $user->id,
      'program_id' => $program->id,
      'progress_count' => $count,
      'target_count' => $program->sessions_required,
      'status' => $status,
      'created_at' => now()->subMonth(),
      'updated_at' => now()->subDays(1),
    ]);

    for ($i = 1; $i <= $count; $i++) {
      $session = ChargingSession::create([
        'member_id' => $user->id,
        'charger_id' => $charger->id,
        'start_time' => now()->subDays(10 - $i)->hour(10),
        'end_time' => now()->subDays(10 - $i)->hour(11),
        'energy_consumed' => 20,
        'cost' => 30,
        'status' => 'completed',
      ]);

      ProgressContributionLog::create([
        'user_progress_tracker_id' => $tracker->id,
        'event_timestamp' => $session->end_time,
        'charging_session_id' => $session->id, // Explicit FK
      ]);
    }
  }

  private function createClaimSnapshot($member, $voucher, $status, $claimedAt, $redeemedAt = null)
  {
    VoucherClaim::create([
      'voucher_id' => $voucher->id,
      'member_id' => $member->id,
      'status' => $status,
      'claimed_at' => $claimedAt,
      'redeemed_at' => $redeemedAt,
      'expiry_date' => $claimedAt->copy()->addDays($voucher->valid_days_after_claim ?? 30),
      'claimed_voucher_code' => $voucher->code,
      'claimed_voucher_name' => $voucher->name,
      'claimed_description' => $voucher->description,
      'claimed_terms' => $voucher->terms,
      'claimed_claim_type' => $voucher->claim_type,
      'claimed_discount_type' => $voucher->discount_type,
      'claimed_discount_value' => $voucher->discount_value,
      'claimed_min_spend' => $voucher->min_spend,
      'claimed_discount_cap' => $voucher->discount_cap,
    ]);
  }
}
