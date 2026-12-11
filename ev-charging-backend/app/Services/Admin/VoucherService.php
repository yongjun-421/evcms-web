<?php

namespace App\Services\Admin;

use App\Models\Voucher;
use App\Models\VoucherEligibility;
use App\Models\Program;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Schema;
use App\Models\UserProgressTracker;
use App\Models\VoucherClaim;

class VoucherService
{
  /**
   * List vouchers with search, filter, and sorting.
   */
  public function listVouchers($request)
  {
    $query = Voucher::query();

    // 1. Search (Name or Code)
    if ($request->filled('search')) {
      $searchTerm = $request->input('search');
      $query->where(function ($q) use ($searchTerm) {
        $q->where('name', 'ilike', '%' . $searchTerm . '%')
          ->orWhere('code', 'ilike', '%' . $searchTerm . '%');
      });
    }

    // 2. Filter by Status
    if ($request->filled('status') && $request->input('status') !== 'All Status') {
      if ($request->input('status') === 'Expired') {
        $query->where('end_date', '<', now());
      } else {
        $query->where('status', $request->input('status'));
      }
    }

    // 3. Filter by Claim Type
    if ($request->filled('claim_type')) {
      $query->where('claim_type', $request->input('claim_type'));
    }

    // 4. Advanced Sorting
    $sortBy = $request->input('sortBy', 'id');
    $sortDirection = $request->input('sortDirection', 'desc');

    switch ($sortBy) {
      // Case A: Discount (Sort by the numerical value)
      case 'discount':
        // Logic:
        // 1. Sort by 'discount_type' (Alphabetical: 'fixed' < 'percentage').
        //    - ASC: Shows Fixed first, then Percentage.
        //    - DESC: Shows Percentage first, then Fixed.
        // 2. Sort by 'discount_value' to order the amounts/percentages correctly within their group.
        $query->orderBy('discount_type', $sortDirection)
          ->orderBy('discount_value', $sortDirection);
        break;
        
      // Case B: Stock (Handle Unlimited/Null)
      case 'stock':
      case 'stock_left':
        // COALESCE(column, default_value): If column is null, use default.
        // treat NULL (Unlimited) as 999,999,999 so it appears as "Huge Stock".
        $query->orderByRaw("COALESCE(stock_left, 999999999) $sortDirection");
        break;

      // Case D: Standard Columns
      default:
        if (Schema::hasColumn('vouchers', $sortBy)) {
          $query->orderBy($sortBy, $sortDirection);
        } else {
          $query->orderBy('created_at', 'desc');
        }
        break;
    }

    return $query->paginate($request->input('perPage', 10));
  }

  /**
   * Retrieve a non-paginated list of vouchers for dropdown selection.
   * Supports filtering by claim type and status.
   * 
   * @param \Illuminate\Http\Request $request
   * @return \Illuminate\Database\Eloquent\Collection
   */
  public function getAllVouchers($request)
  {
    // Select only necessary fields to optimize performance
    $query = Voucher::query()
      ->select('id', 'name', 'code', 'claim_type', 'status', 'stock_left', 'total_stock');

    // Filter by Claim Type (e.g. 'Automatic' for Programs)
    if ($request->filled('claim_type')) {
      $query->where('claim_type', $request->input('claim_type'));
    }

    // Filter by Status (e.g. 'active')
    if ($request->filled('status')) {
      $query->where('status', $request->input('status'));
    }

    return $query->get();
  }

  /**
   * Create a new voucher with targeting rules.
   */
  public function createVoucher(array $data)
  {
    return DB::transaction(function () use ($data) {
      // 1. Create Voucher
      // Initialize stock_left equal to total_stock
      $data['stock_left'] = $data['total_stock'] ?? null;

      $voucher = Voucher::create($data);

      // 2. Sync Targeting Rules (Eligibilities)
      $this->syncEligibilities($voucher, $data);

      return $voucher;
    });
  }

  /**
   * Update a voucher.
   */
  public function updateVoucher(Voucher $voucher, array $data)
  {
    return DB::transaction(function () use ($voucher, $data) {


      // STOCK ADJUSTMENT LOGIC
      // Only calculate if total_stock is present in the request
      if (array_key_exists('total_stock', $data)) {
        $newTotal = $data['total_stock']; 
        $oldTotal = $voucher->total_stock; 

        // Scenario 1: Changing to Unlimited
        if ($newTotal === null) {
          $data['stock_left'] = null;
        }
        // Scenario 2: Changing from Unlimited to Limited
        elseif ($oldTotal === null && $newTotal !== null) {
          // Check how many have been claimed to set accurate stock left
          // Stock Left = New Total - Already Claimed
          $claimedCount = $voucher->claims()->count();
          $data['stock_left'] = max(0, $newTotal - $claimedCount);
        }
        // Scenario 3: Adjusting Limited Stock (e.g., 100 -> 150, or 100 -> 80)
        elseif ($newTotal !== $oldTotal) {
          // Calculate the difference (e.g., +50 or -20)
          $difference = $newTotal - $oldTotal;
          // Apply difference to current stock left
          $data['stock_left'] = $voucher->stock_left + $difference;
        }

        // Ensure stock_left doesn't go below 0 (though frontend validation helps)
        if (isset($data['stock_left']) && $data['stock_left'] < 0) {
          $data['stock_left'] = 0; 
        }
      }




      $voucher->update($data);

      // 2. Sync Targeting Rules
      // Only sync if claim_type is NOT automatic. Automatic vouchers have no targeting on themselves.
      if ($voucher->claim_type !== 'Automatic') {
        // Delete old rules and insert new ones
        $voucher->eligibilities()->delete();
        $this->syncEligibilities($voucher, $data);
      } else {
        // If changed to Automatic, clear all existing targeting rules
        $voucher->eligibilities()->delete();
      }

      return $voucher->refresh();
    });
  }

  /**
   * Helper to save eligibility rules to the explicit foreign key table.
   * 
   * @param Voucher $voucher The voucher model instance.
   * @param array $data The validated input data containing targeting arrays.
   */
  private function syncEligibilities(Voucher $voucher, array $data)
  {
    // A. Tiers
    if (!empty($data['eligible_tiers'])) {
      foreach ($data['eligible_tiers'] as $tierId) {
        // Explicitly set 'membership_tier_id'.
        $voucher->eligibilities()->create([
          'membership_tier_id' => $tierId,
        ]);
      }
    }

    // B. Plans
    if (!empty($data['eligible_plans'])) {
      foreach ($data['eligible_plans'] as $planId) {
        $voucher->eligibilities()->create([
          'membership_plan_id' => $planId,
        ]);
      }
    }

    // C. Specific Members
    if (!empty($data['specific_members'])) {
      foreach ($data['specific_members'] as $memberId) {
        $voucher->eligibilities()->create([
          'member_id' => $memberId,
        ]);
      }
    }
  }

  /**
   * Generate a unique random voucher code.
   */
  public function generateUniqueCode()
  {
    do {
      // Generate 8-char uppercase string e.g., "PROMO8X2"
      $code = Str::upper(Str::random(8));
    } while (Voucher::where('code', $code)->exists());

    return $code;
  }

  /**
   * Delete a voucher (with protection).
   */
  public function deleteVoucher(Voucher $voucher)
  {
    // 1. Cannot delete if linked to an active Program
    $activeProgram = Program::where('reward_voucher_id', $voucher->id)
      ->where('status', 'active')
      ->exists();

    if ($activeProgram) {
      throw ValidationException::withMessages([
        'voucher' => ['Cannot delete this voucher because it is currently being used by an Active Program. Please deactivate the program first.']
      ]);
    }

    // 2. Cannot delete an Active voucher.
    // Prevents accidental deletion of running campaigns.
    if ($voucher->status === 'active') {
      throw ValidationException::withMessages([
        'voucher' => ['Cannot delete an Active voucher. Please deactivate it first.']
      ]);
    }
    
    // 2. Soft Delete
    $voucher->delete();
  }

  public function bulkDeleteVouchers(array $ids)
  {
    // Check all vouchers for protection rules
    foreach ($ids as $id) {
      $voucher = Voucher::find($id);
      if ($voucher) {
        $this->deleteVoucher($voucher); 
      }
    }
  }


  /**
   * Manually retry issuing a reward for a completed but unrewarded tracker.
   * 
   * STANDALONE LOGIC:
   * Capable of handling all 7 program condition types, including complex 
   * referral structures and batch rewards (e.g. rewarding 5 friends at once).
   * 
   * @param int $trackerId
   * @return void
   * @throws ValidationException
   */
  public function retryReward($trackerId)
  {
    return DB::transaction(function () use ($trackerId) {
      // 1. Fetch Data with Deep Relationships
      // need logs and members to identify who exactly contributed.
      $tracker = UserProgressTracker::with(['program.rewardVoucher', 'member.referrer', 'logs.member'])
        ->findOrFail($trackerId);

      $program = $tracker->program;
      $voucher = $program->rewardVoucher;
      $trackerOwner = $tracker->member; // The owner of the progress bar

      // 2. Basic Validation (Status)
      if ($tracker->status === 'rewarded') {
        throw ValidationException::withMessages(['message' => 'This tracker has already been rewarded.']);
      }
      if ($tracker->status !== 'completed') {
        throw ValidationException::withMessages(['message' => 'Tracker requirements are not met yet.']);
      }

      // 3. Voucher Health Check
      if (!$voucher) {
        throw ValidationException::withMessages(['message' => 'Reward voucher is missing.']);
      }
      if ($voucher->status !== 'active') {
        throw ValidationException::withMessages(['message' => 'Reward voucher is currently inactive.']);
      }
      if ($voucher->start_date && now()->lt($voucher->start_date)) {
        throw ValidationException::withMessages(['message' => 'The reward voucher promotion has not started yet.']);
      }
      if ($voucher->end_date && now()->gt($voucher->end_date)) {
        throw ValidationException::withMessages(['message' => 'The reward voucher promotion has expired.']);
      }

      // 4. SMART ROLE RESOLUTION (The Core Logic)
      // determine the list of recipients based on the 7 Condition Types.

      $recipients = collect(); // Use Collection for easy merging
      $issueTo = $program->reward_issued_to; // 'target_user', 'referrer', 'both'
      $condition = $program->condition_type;

      // --- ROLE A: THE REFERRER ---
      if ($issueTo === 'referrer' || $issueTo === 'both') {
        if ($condition === 'ON_X_REFERRAL_CHARGES') {
          // SCENARIO 7: Referee charges X times.
          // Tracker belongs to Referee (Downline). Reward goes to Upline.
          if ($trackerOwner->referrer) {
            $recipients->push($trackerOwner->referrer);
          }
        } elseif (in_array($condition, ['ON_X_REGISTRATIONS', 'ON_REFERRED_USER_REGISTRATION', 'ON_REFERRED_USER_FIRST_CHARGE'])) {
          // SCENARIO 4, 5, 6: Referral Events.
          // Tracker belongs to Referrer. Reward goes to Owner.
          $recipients->push($trackerOwner);
        }
        // Note: Personal milestones (1-3) should not have 'referrer' set, but if they do, we ignore or could add logic.
      }

      // --- ROLE B: THE TARGET USER / CONTRIBUTORS ---
      if ($issueTo === 'target_user' || $issueTo === 'both') {
        if ($condition === 'ON_X_REGISTRATIONS') {
          // SCENARIO 6: Refer 5 Users (Batch Reward).
          // If target_user gets reward, it means ALL 5 FRIENDS get a voucher.
          // Extract all members from the contribution logs.
          $friends = $tracker->logs->pluck('member')->filter();
          $recipients = $recipients->merge($friends);
        } elseif ($condition === 'ON_X_REFERRAL_CHARGES') {
          // SCENARIO 7: Referee charges X times.
          // The Tracker Owner IS the Referee (Target User).
          $recipients->push($trackerOwner);
        } elseif (in_array($condition, ['ON_REFERRED_USER_REGISTRATION', 'ON_REFERRED_USER_FIRST_CHARGE'])) {
          // SCENARIO 4, 5: Instant Referral.
          // Tracker Owner is Referrer. Target User is the one in the log.
          // (Assuming Instant logic created a tracker for tracking purposes)
          $friend = $tracker->logs->last()?->member;
          if ($friend) $recipients->push($friend);
        } else {
          // SCENARIO 1, 2, 3: Personal Milestones.
          // Tracker Owner IS the Target User.
          $recipients->push($trackerOwner);
        }
      }

      // 5. Stock Pre-Check (Atomic Fairness)
      // Ensure we have enough stock for EVERYONE in the list.
      $neededQuantity = $recipients->count();

      if ($neededQuantity === 0) {
        throw ValidationException::withMessages(['message' => 'No valid recipients found based on program rules.']);
      }

      if ($voucher->total_stock !== null && $voucher->stock_left < $neededQuantity) {
        throw ValidationException::withMessages([
          'message' => "Insufficient stock. Needed: {$neededQuantity}, Remaining: {$voucher->stock_left}."
        ]);
      }

      // 6. Issue Logic (Snapshot Creation)
      foreach ($recipients as $recipient) {
        VoucherClaim::create([
          'voucher_id' => $voucher->id,
          'member_id' => $recipient->id,
          'status' => 'claimed',
          'claimed_at' => now(),
          'expiry_date' => now()->addDays($voucher->valid_days_after_claim ?? 30),

          // Snapshot Data (Copied to be independent)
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
      }

      // 7. Update Tracker Status
      // Mark as rewarded so we don't issue again.
      $tracker->update(['status' => 'rewarded']);
    });
  }
}
