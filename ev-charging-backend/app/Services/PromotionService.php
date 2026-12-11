<?php

namespace App\Services;

use App\Models\Member;
use App\Models\MemberPoint;
use App\Models\PointHistory;
use Illuminate\Support\Str;
use App\Models\Program;
use App\Models\ProgressContributionLog;
use App\Models\UserProgressTracker;
use App\Models\Voucher;
use App\Models\VoucherClaim;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PromotionService
{
    // =========================================================================
    // PART 1: MANUAL CLAIM LOGIC (For Mobile App "Voucher Center")
    // =========================================================================

  /**
   * Get list of vouchers available for a member to manually claim.
   * Filters by: Status, Date, Stock, Targeting (Tier/Plan), Usage Limit.
   */
  public function getAvailableVouchersForMember(Member $member)
  {
    // 1. Basic Filter: Active, Manual Type, Valid Dates, Stock > 0
    $candidates = Voucher::where('status', 'active')
      ->whereIn('claim_type', ['Free Claim', 'By Points'])
      ->where(function ($q) {
        $q->whereNull('start_date')->orWhere('start_date', '<=', now());
      })
      ->where(function ($q) {
        $q->whereNull('end_date')->orWhere('end_date', '>=', now());
      })
      ->where(function ($q) {
        $q->whereNull('total_stock')->orWhereColumn('stock_left', '>', DB::raw(0));
      })
      ->with('eligibilities') // Eager load for filtering
      ->get();

    // 2. Complex Logic Filter (Targeting & Limits)
    return $candidates->filter(function ($voucher) use ($member) {

      // A. Check Usage Limit
      $claimedCount = VoucherClaim::where('voucher_id', $voucher->id)
        ->where('member_id', $member->id)
        ->count();

      if ($claimedCount >= $voucher->usage_limit_per_user) {
        return false;
      }

      // B. Check Targeting (Tier & Plan)
      // If eligibilities exist for a type, user MUST match at least one.
      // If no eligibilities exist, it means "Open to All".

      // Tier Check
      $tierIds = $voucher->eligibilities->pluck('membership_tier_id')->filter()->all();
      if (!empty($tierIds)) {
        $currentTierId = $member->currentTier?->membership_tier_id;
        if (!$currentTierId || !in_array($currentTierId, $tierIds)) {
          return false;
        }
      }

      // Plan Check
      $planIds = $voucher->eligibilities->pluck('membership_plan_id')->filter()->all();
      if (!empty($planIds)) {
        $currentPlanId = $member->currentPlan?->membership_plan_id;
        if (!$currentPlanId || !in_array($currentPlanId, $planIds)) {
          return false;
        }
      }

      // Specific Member Check
      $specificMemberIds = $voucher->eligibilities->pluck('member_id')->filter()->all();
      if (!empty($specificMemberIds)) {
        if (!in_array($member->id, $specificMemberIds)) {
          return false;
        }
      }

      return true;
    })->values();
  }

  /**
   * Handle manual voucher redemption (Free or By Points).
   */
  public function redeemVoucher(Member $member, int $voucherId)
  {
    return DB::transaction(function () use ($member, $voucherId) {
      // 1. Fetch & Lock Voucher
      $voucher = Voucher::where('id', $voucherId)
        ->where('status', 'active')
        ->first();

      if (!$voucher) {
        throw ValidationException::withMessages(['voucher' => 'Voucher not found or inactive.']);
      }

      // 2. Validate Type
      if ($voucher->claim_type === 'Automatic') {
        throw ValidationException::withMessages(['voucher' => 'This voucher cannot be claimed manually.']);
      }

      // Validate Date Range
      // Ensure the campaign is currently running.
      if ($voucher->start_date && now()->lt($voucher->start_date)) {
        throw ValidationException::withMessages(['voucher' => 'This promotion has not started yet.']);
      }
      if ($voucher->end_date && now()->gt($voucher->end_date)) {
        throw ValidationException::withMessages(['voucher' => 'This promotion has expired.']);
      }

      // 3. Check Stock
      if ($voucher->total_stock !== null && $voucher->stock_left <= 0) {
        throw ValidationException::withMessages(['voucher' => 'Voucher is out of stock.']);
      }

      // 4. Check Limits
      $count = VoucherClaim::where('voucher_id', $voucher->id)->where('member_id', $member->id)->count();
      if ($count >= $voucher->usage_limit_per_user) {
        throw ValidationException::withMessages(['voucher' => 'You have reached the claim limit for this voucher.']);
      }

      // 5. Handle Points Deduction
      if ($voucher->claim_type === 'By Points') {
        $requiredPoints = $voucher->points_required;
        $wallet = $member->points;

        if (!$wallet || $wallet->available_points < $requiredPoints) {
          throw ValidationException::withMessages(['points' => 'Insufficient points.']);
        }

        $wallet->decrement('available_points', $requiredPoints);

        $member->pointHistories()->create([
          'points' => -$requiredPoints,
          'description' => "Redeemed voucher: {$voucher->name}",
        ]);
      }

      // 6. Issue the Voucher
      return $this->issueVoucher($member, $voucher);
    });
  }

    // =========================================================================
    // PART 2: AUTOMATION ENGINE (The Logic Brain)
    // =========================================================================

  /**
   * Main Entry Point for Mobile App Triggers.
   * 
   * @param string $eventType (e.g., 'ON_REGISTRATION', 'ON_X_CHARGES')
   * @param Member $actor The user performing the action.
   * @param mixed $relatedEntity The proof (Member model or ChargingSession model).
   */
  public function handleTrigger(string $eventType, Member $actor, $relatedEntity = null)
  {
    // Find matching active programs
    $programs = Program::where('status', 'active')
      ->where('condition_type', $eventType)
      ->where(function ($q) {
        $q->whereNull('start_date')->orWhere('start_date', '<=', now());
      })
      ->where(function ($q) {
        $q->whereNull('end_date')->orWhere('end_date', '>=', now());
      })
      ->get();

    // process program
    foreach ($programs as $program) {
      $this->processProgram($program, $actor, $relatedEntity);
    }
  }

  /**
   * Router logic to handle Personal vs Referral logic.
   */
  private function processProgram(Program $program, Member $actor, $relatedEntity)
  {
    // 'ON_X_REGISTRATIONS' does not contain the word 'REFER', so str_contains failed.
    $referralConditions = [
      'ON_REFERRED_USER_REGISTRATION',
      'ON_REFERRED_USER_FIRST_CHARGE',
      'ON_X_REGISTRATIONS',
      'ON_X_REFERRAL_CHARGES'
    ];

    // Check if the current program's condition is in the referral list
    $isReferralProgram = in_array($program->condition_type, $referralConditions);

    if ($isReferralProgram) {
      // --- REFERRAL LOGIC ---
      // Logic: The 'actor' is the New User. The 'beneficiary' (tracker owner) is the Referrer.

      if (!$actor->referrer_id) {
        return; // No referrer, this program doesn't apply.
      }

      $referrer = Member::find($actor->referrer_id);
      if (!$referrer) return;

      // // Referrel Logic
      if ($program->condition_type === 'ON_X_REFERRAL_CHARGES') {
        $this->updateProgress($program, $actor, $actor, $relatedEntity);
      } else {
        $this->updateProgress($program, $referrer, $actor, $relatedEntity);
      }
    } else {
      // Personal Logic
      $this->updateProgress($program, $actor, $actor, $relatedEntity);
    }
  }

  /**
   * Updates the progress tracker and checks for completion.
   * 
   * @param Program $program The program being tracked.
   * @param Member $trackerOwner Who owns the progress bar? (Referrer for Registration tasks, Referee for Charging tasks)
   * @param Member $contributor The specific person who performed the action this time.
   * @param mixed $evidence The db record (Member or ChargingSession).
   */
  private function updateProgress(Program $program, Member $trackerOwner, Member $contributor, $evidence)
  {
    $targetCount = $program->users_required ?? $program->sessions_required ?? 1;

    // 1. Get or Create Tracker
    $tracker = UserProgressTracker::firstOrCreate(
      [
        'member_id' => $trackerOwner->id,
        'program_id' => $program->id
      ],
      [
        'target_count' => $targetCount,
        'progress_count' => 0,
        'status' => 'in_progress'
      ]
    );

    // Stop if already finished
    if ($tracker->status === 'rewarded' || $tracker->status === 'completed') return;

    // 2. Log Contribution & De-duplication
    $query = ProgressContributionLog::where('user_progress_tracker_id', $tracker->id);

    if ($evidence instanceof Member) {
      $query->where('member_id', $evidence->id);
    } elseif ($evidence instanceof \App\Models\ChargingSession) {
      $query->where('charging_session_id', $evidence->id);
    }

    // If duplicate event, stop.
    if ($query->exists()) {
      return;
    }

    // 3. Create New Log Entry
    $logData = [
      'user_progress_tracker_id' => $tracker->id,
      'event_timestamp' => now(),
    ];

    if ($evidence instanceof Member) {
      $logData['member_id'] = $evidence->id;
    } elseif ($evidence instanceof \App\Models\ChargingSession) {
      $logData['charging_session_id'] = $evidence->id;
    }

    ProgressContributionLog::create($logData);

    // 4. Increment & Check Completion
    $tracker->increment('progress_count');

    if ($tracker->progress_count >= $tracker->target_count) {
      $tracker->update(['status' => 'completed']);

      // Prepare the list of Contributors (Who gets the reward?)

      // Contributors List Logic
      $contributorsList = [];
      if ($program->condition_type === 'ON_X_REGISTRATIONS') {
        $contributorsList = $tracker->logs()->with('member')->get()->pluck('member')->filter()->all();
      } else {
        $contributorsList = [$contributor];
      }

      // 5. Distribute Reward
      // pass the tracker owner (Referrer) and the list of contributors (Friends)
      $success = $this->distributeReward($program, $trackerOwner, $contributorsList);

      if ($success) {
        $tracker->update(['status' => 'rewarded']);
      }
    }
  }

  /**
   * The Dispatcher: Decides who gets the voucher based on 'reward_issued_to'.
   * Handles Batch Logic (e.g. 1 Referrer + 5 Friends).
   * 
   * @param Program $program
   * @param Member $trackerOwner (The person holding the context/progress bar)
   * @param array $contributors (List of Members who contributed/did the action)
   * @return bool True if vouchers were issued, False if stock failed.
   */
  private function distributeReward(Program $program, Member $trackerOwner, array $contributors): bool
  {
    $voucher = $program->rewardVoucher;

    // 1. Basic Validation
    if (!$voucher || $voucher->status !== 'active') {
      return false;
    }

    // 2. Identify Recipients List
    $finalRecipients = [];
    $issueTo = $program->reward_issued_to; // 'target_user', 'referrer', 'both'

    // Logic A: Reward "Target User" (The Contributors)
    if ($issueTo === 'target_user' || $issueTo === 'both') {
      foreach ($contributors as $user) {
        if ($user) $finalRecipients[] = $user;
      }
    }

    // Logic B: Reward "Referrer"
    // If reward is for referrer or both, find the upline.
    if ($issueTo === 'referrer' || $issueTo === 'both') {
      // SPECIAL CASE: Cumulative Referral Charges
      if ($program->condition_type === 'ON_X_REFERRAL_CHARGES') {
        if ($trackerOwner->referrer) {
          $finalRecipients[] = $trackerOwner->referrer;
        }
      }
      // STANDARD CASE: All other Referral Programs
      else {
        $finalRecipients[] = $trackerOwner;
      }
    }

    // 3. Stock Pre-Check (Atomic Fairness)
    $neededQuantity = count($finalRecipients);
    if ($neededQuantity === 0) return true; // No one to reward, consider done.
    if ($voucher->total_stock !== null && $voucher->stock_left < $neededQuantity) {
      Log::warning("Program {$program->id} insufficient stock. Needed: {$neededQuantity}, Left: {$voucher->stock_left}");
      return false;
    }

    // 4. Execution: Issue Vouchers
    foreach ($finalRecipients as $recipient) {
      $this->issueVoucher($recipient, $voucher);
    }
    return true;
  }

    // =========================================================================
    // PART 3: CORE ISSUER (The Atomic Transaction)
    // =========================================================================

  /**
   * Private helper to actually create the claim record.
   * Handles Snapshotting and Stock decrement.
   */
  private function issueVoucher(Member $member, Voucher $voucher)
  {
    // Atomic check for stock to prevent race conditions
    if ($voucher->total_stock !== null && $voucher->stock_left <= 0) {
      Log::warning("Voucher {$voucher->id} out of stock during issue attempt for member {$member->id}");
      return null;
    }

    // Snapshot Data
    $claim = VoucherClaim::create([
      'voucher_id' => $voucher->id,
      'member_id' => $member->id,
      'status' => 'claimed',
      'claimed_at' => now(),
      'expiry_date' => now()->addDays($voucher->valid_days_after_claim ?? 30),

      // Snapshot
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

    // Decrement Stock
    if ($voucher->total_stock !== null) {
      $voucher->decrement('stock_left');
    }

    return $claim;
  }
}
