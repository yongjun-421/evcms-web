<?php

namespace App\Services\Admin;

use App\Models\Member;
use App\Models\MembershipPlan;
use App\Models\MembershipTier;
use App\Notifications\Admin\User\WelcomeMemberNotification;
use App\Notifications\Admin\User\MemberResetPasswordNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use App\Services\PromotionService; 

class MemberManagementService
{

  // With Promotion Service
  public function __construct(protected PromotionService $promotionService) {}

  /**
   * List members with advanced search, filtering, and relationship sorting.
   * 
   * @param Request $request The HTTP request containing query parameters.
   * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
   */
  public function listMembers(Request $request)
  {
    // 1. Initialize Query
    // Use 'select' to avoid column name collisions during joins (e.g., 'id', 'created_at').
    $query = Member::query()->select('members.*');

    // 2. Eager Loading
    // Pre-load relationships to prevent N+1 query performance issues.
    $query->with(['points', 'currentTier', 'currentPlan', 'latestPlanRecord', 'referrer']);

    // 3. Search Logic (Global Search)
    if ($request->filled('search')) {
      $searchTerm = $request->input('search');
      $query->where(function ($q) use ($searchTerm) {
        $q->where(DB::raw("CAST(id AS TEXT)"), 'ilike', '%' . $searchTerm . '%')
          ->orWhere('full_name', 'ilike', '%' . $searchTerm . '%')
          ->orWhere('email', 'ilike', '%' . $searchTerm . '%')
          ->orWhere('refer_code', 'ilike', '%' . $searchTerm . '%');
      });
    }

    // 4. Filter Logic
    if ($request->filled('status') && $request->input('status') !== 'All Status') {
      $query->where('status', $request->input('status'));
    }

    // 5. Advanced Sorting Logic (The Complex Part)
    $sortBy = $request->input('sortBy', 'id');
    $sortDirection = $request->input('sortDirection', 'desc');

    switch ($sortBy) {
      // Sort by related Member Points
      case 'accumulated_points':
      case 'available_points':
        $query->leftJoin('member_points', 'members.id', '=', 'member_points.member_id')
          ->orderBy("member_points.$sortBy", $sortDirection);
        break;

      // Sort by related Current Tier Name
      case 'tier_name':
        $query->leftJoin('membership_tier_records', function ($join) {
          $join->on('members.id', '=', 'membership_tier_records.member_id')
            ->whereNull('membership_tier_records.end_date'); // Only active tier
        })
          ->orderBy('membership_tier_records.tier_name', $sortDirection);
        break;

      // Sort by related Current Plan Name
      case 'plan_name':
        $query->leftJoin('membership_plan_records', function ($join) {
          $join->on('members.id', '=', 'membership_plan_records.member_id')
            ->whereDate('membership_plan_records.start_date', '<=', now())
            ->whereDate('membership_plan_records.end_date', '>=', now()); // Only active plan
        })
          ->orderBy('membership_plan_records.plan_name', $sortDirection);
        break;

      // Default sorting for direct columns (id, full_name, email, status)
      default:
        // Allow sorting by any column that actually exists on the members table
        if (Schema::hasColumn('members', $sortBy)) {
          $query->orderBy("members.$sortBy", $sortDirection);
        } else {
          $query->orderBy('members.id', 'desc');
        }
        break;
    }

    return $query->paginate($request->input('perPage', 10));
  }

  // Helper method to generate referral code
  private function generateUniqueReferralCode(): string
  {
    do {
      $code = strtoupper(Str::random(8));
    } while (Member::where('refer_code', $code)->exists());

    return $code;
  }

  /**
   * Create a new member and initialize all associated records.
   */
  public function createMember(array $data): Member
  {
    Log::info('CreateMember Service Received Data:', $data);
    $member = DB::transaction(function () use ($data) {

      $newReferralCode = $this->generateUniqueReferralCode();

      // 1. Create Member
      $member = Member::create([
        'full_name' => $data['full_name'],
        'email'     => $data['email'],
        'phone_no'  => $data['phone_no'],
        'status'    => $data['status'],
        'password'  => Hash::make(Str::random(40)),
        'refer_code' => $newReferralCode,
        'referrer_id' => $data['referrer_id'] ?? null,
      ]);

      // 2. Initialize Points
      $member->points()->create([
        'accumulated_points' => $data['accumulated_points'] ?? 0,
        'available_points'   => $data['available_points'] ?? 0,
      ]);

      // 3. Initialize Tier
      $tier = MembershipTier::find($data['membership_tier_id']);
      $member->tierRecords()->create([
        'membership_tier_id' => $tier->id,
        'tier_name'          => $tier->name,
        'start_date'         => now(),
        'end_date'           => null,
      ]);

      // 4. Initialize Plan (Optional)
      if (!empty($data['membership_plan_id'])) {

        $plan = MembershipPlan::find($data['membership_plan_id']);

        // Parse Y-m-d string into Carbon object (Start of Day)
        $startDate = Carbon::createFromFormat('Y-m-d', $data['start_date'])->startOfDay();

        // Parse End Date (End of Day)
        $endDate = Carbon::createFromFormat('Y-m-d', $data['end_date'])->endOfDay();

        $member->planRecords()->create([
          'membership_plan_id' => $plan->id,
          'plan_name'          => $plan->name,
          'price_paid'         => $plan->price,
          'point_rate'         => $plan->point_rate,
          'extra_discount'     => $plan->extra_discount,
          'duration_in_days'   => $plan->duration_in_days,
          'start_date'         => $startDate,
          'end_date'           => $endDate,
        ]);
      }

      // 5. Send Notification
      $token = Password::getRepository()->create($member);
      $member->notify(new WelcomeMemberNotification($token));
      return $member; 
    });


    // --- Promotion Trigger ---
    try {
      // A. Trigger Registration
      $this->promotionService->handleTrigger('ON_REGISTRATION', $member, $member);

      // B. Trigger Referrer
      if ($member->referrer_id) {
        // 1. Referrer gets reward immediately
        $this->promotionService->handleTrigger('ON_REFERRED_USER_REGISTRATION', $member, $member);

        // 2. Trigger Add Progress
        $this->promotionService->handleTrigger('ON_X_REGISTRATIONS', $member, $member);
      }
    } catch (\Exception $e) {
      Log::error("Promotion trigger failed for member {$member->id}: " . $e->getMessage());
    }

    return $member;
  }

  /**
   * Update member details and intelligently handle changes in Tier, Plan, or Points.
   * 
   * @param Member $member The member instance to update.
   * @param array $data The validated data.
   * @return Member The updated member instance.
   */
  public function updateMember(Member $member, array $data): Member
  {
    return DB::transaction(function () use ($member, $data) {
      // 1. Update Basic Info
      $member->update([
        'full_name' => $data['full_name'],
        'email'     => $data['email'],
        'phone_no'  => $data['phone_no'],
        'status'    => $data['status'],
      ]);

      // 2. Smart Update: Points
      // Only update if values have changed to avoid unnecessary DB writes.
      if (
        $member->points->accumulated_points != $data['accumulated_points'] ||
        $member->points->available_points != $data['available_points']
      ) {

        $member->points()->update([
          'accumulated_points' => $data['accumulated_points'],
          'available_points'   => $data['available_points'],
        ]);
      }

      // 3. Smart Update: Membership Tier
      // If the tier ID has changed, close the old record and start a new one.
      $currentTierRecord = $member->currentTier;
      if (!$currentTierRecord || $currentTierRecord->membership_tier_id != $data['membership_tier_id']) {

        // Close old tier record
        if ($currentTierRecord) {
          $currentTierRecord->update(['end_date' => now()]);
        }

        // Create new tier record
        $newTier = MembershipTier::find($data['membership_tier_id']);
        $member->tierRecords()->create([
          'membership_tier_id' => $newTier->id,
          'tier_name'          => $newTier->name,
          'start_date'         => now(),
          'end_date'           => null,
        ]);
      }

      // 4. Smart Update: Membership Plan
      // If plan ID changed OR dates changed, handle it as a subscription change.
      $currentPlanRecord = $member->currentPlan;

      // Logic: Update plan if a new plan ID is provided AND it differs from current.
      // If 'membership_plan_id' is explicitly null in data, it might mean cancel plan (logic omitted for simplicity unless requested).
      if (!empty($data['membership_plan_id'])) {
        // Check if it's a different plan OR if the user is assigning a plan where there was none.
        if (!$currentPlanRecord || $currentPlanRecord->membership_plan_id != $data['membership_plan_id']) {

          // Expire old plan immediately
          if ($currentPlanRecord) {
            $currentPlanRecord->update(['end_date' => now()]);
          }

          // Create new plan record
          $newPlan = MembershipPlan::find($data['membership_plan_id']);

          // Parse Y-m-d string into Carbon object (Start of Day)
          $startDate = Carbon::createFromFormat('Y-m-d', $data['start_date'])->startOfDay();

          // Parse End Date (End of Day)
          $endDate = Carbon::createFromFormat('Y-m-d', $data['end_date'])->endOfDay();

          $member->planRecords()->create([
            'membership_plan_id' => $newPlan->id,
            'plan_name'          => $newPlan->name,
            'price_paid'         => $newPlan->price,
            'point_rate'         => $newPlan->point_rate,
            'extra_discount'     => $newPlan->extra_discount,
            'duration_in_days'   => $newPlan->duration_in_days,
            'start_date'         => $startDate,
            'end_date'           => $endDate,
          ]);
        } else {
          // Same plan, but maybe dates changed?
          // Allow updating dates of the current active plan directly.
          $currentPlanRecord->update([
            'start_date' => $data['start_date'],
            'end_date'   => $data['end_date'],
          ]);
        }
      }

      return $member->refresh();
    });
  }

  /**
   * Soft delete a member.
   */
  public function deleteMember(Member $member): void
  {
    $member->delete();
  }

  /**
   * Bulk soft delete members.
   */
  public function bulkDeleteMembers(array $ids): void
  {
    Member::whereIn('id', $ids)->delete();
  }

  /**
   * Unban a member by clearing the banned_until timestamp.
   */
  public function unbanMember(Member $member): void
  {
    // Reset the banned_until timestamp to null.
    $member->update(['banned_until' => null]);
  }

  /**
   * Trigger a password reset/setup email manually by Admin.
   */
  public function sendPasswordReset(Member $member): void
  {
    $token = Password::getRepository()->create($member);
    $member->notify(new MemberResetPasswordNotification($token));
  }
}
