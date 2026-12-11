<?php

namespace App\Services\Admin;

use App\Models\VoucherClaim;
use App\Models\UserProgressTracker;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class HistoryService
{
  /**
   *  List voucher claims with advanced search, filtering, and sorting.
   */
  public function listClaims(Request $request)
  {
    // Initialize query with selection to avoid column collision during joins
    $query = VoucherClaim::query()->select('voucher_claims.*')->with(['member.currentTier', 'member.currentPlan']);

    // Select * to avoid issues, load member for display
    $query = VoucherClaim::query()->select('voucher_claims.*')->with(['member']);

    // 1. Search Logic (Fixed & Safe)
    if ($request->filled('search')) {
      $search = $request->input('search');

      $query->where(function ($q) use ($search) {
        // Search Voucher Snapshot fields (Text)
        $q->where('claimed_voucher_code', 'ilike', "%{$search}%")
          ->orWhere('claimed_voucher_name', 'ilike', "%{$search}%");

        // Search Associated Member fields
        $q->orWhereHas('member', function ($subQ) use ($search) {
          // Search Member Name
          $subQ->where('full_name', 'ilike', "%{$search}%");

          // Only search Member ID if the input is a number
          if (is_numeric($search)) {
            $subQ->orWhere('id', $search);
          }
        });
      });
    }

    // 2. Filter by Status
    if ($request->filled('status') && $request->input('status') !== 'All Status') {
      $status = strtolower($request->input('status'));
      switch ($status) {
        case 'redeemed': // or 'used'
          $query->where('status', 'redeemed');
          break;
        case 'expired':
          $query->where('status', 'claimed')->where('expiry_date', '<', now());
          break;
        case 'claimed':
          $query->where('status', 'claimed')->where('expiry_date', '>=', now());
          break;
      }
    }

    // 3. Sorting (Enhanced)
    $sortBy = $request->input('sortBy', 'created_at');
    $sortDirection = $request->input('sortDirection', 'desc');

    switch ($sortBy) {
      case 'member_name':
      case 'member_id':
        $query->leftJoin('members', 'voucher_claims.member_id', '=', 'members.id')
          ->orderBy('members.full_name', $sortDirection);
        break;

      case 'claimed_voucher_name':
      case 'voucher_name': // Mapping frontend key
        $query->orderBy('claimed_voucher_name', $sortDirection);
        break;

      case 'claim_date':
        $query->orderBy('claimed_at', $sortDirection);
        break;

      case 'redeemed_date':
        $query->orderBy('redeemed_at', $sortDirection);
        break;

      default:
        if (Schema::hasColumn('voucher_claims', $sortBy)) {
          $query->orderBy("voucher_claims.$sortBy", $sortDirection);
        } else {
          $query->orderBy('voucher_claims.created_at', 'desc');
        }
        break;
    }

    return $query->paginate($request->input('perPage', 10));
  }

  /**
   * List program trackers with advanced search and sorting.
   * 
   * @param Request $request
   * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
   */
  public function listTrackers(Request $request)
  {
    // Select * from main table to avoid overwriting IDs during joins
    $query = UserProgressTracker::query()->select('user_progress_trackers.*')->with(['member', 'program']);

    // 1. Search Logic (Safe for IDs and Strings)
    if ($request->filled('search')) {
      $search = $request->input('search');

      $query->where(function ($q) use ($search) {
        // Search Member Name
        $q->whereHas('member', function ($mq) use ($search) {
          $mq->where('full_name', 'ilike', "%{$search}%");
          // Only search ID if input is numeric
          if (is_numeric($search)) {
            $mq->orWhere('id', $search);
          }
        })
          // OR Search Program Name
          ->orWhereHas('program', function ($pq) use ($search) {
            $pq->where('name', 'ilike', "%{$search}%");
          });
      });
    }

    // 2. Filter Status
    if ($request->filled('status') && $request->input('status') !== 'All Status') {
      $query->where('status', strtolower($request->input('status')));
    }

    if ($request->filled('program_id')) {
      $query->where('program_id', $request->input('program_id'));
    }

    // 3. Sorting (Enhanced with Joins)
    $sortBy = $request->input('sortBy', 'updated_at');
    $sortDirection = $request->input('sortDirection', 'desc');

    switch ($sortBy) {
      case 'member_name':
      case 'member_id':
        $query->leftJoin('members', 'user_progress_trackers.member_id', '=', 'members.id')
          ->orderBy('members.full_name', $sortDirection);
        break;

      case 'program_name':
      case 'program_id':
        $query->leftJoin('programs', 'user_progress_trackers.program_id', '=', 'programs.id')
          ->orderBy('programs.name', $sortDirection);
        break;

      case 'progress':
      case 'progress_count':
        $query->orderBy('progress_count', $sortDirection);
        break;

      default:
        if (Schema::hasColumn('user_progress_trackers', $sortBy)) {
          $query->orderBy("user_progress_trackers.$sortBy", $sortDirection);
        } else {
          $query->orderBy('user_progress_trackers.updated_at', 'desc');
        }
        break;
    }

    return $query->paginate($request->input('perPage', 10));
  }

  /**
   * Get single tracker details with logs.
   */
  public function getTrackerDetails(UserProgressTracker $tracker)
  {
    $tracker->load([
      'member',
      'program.rewardVoucher', 
      'logs.member',
      'logs.chargingSession'
    ]);
    return $tracker;
  }


  /**
   * Calculate stats for Voucher Claims.
   */
  public function getClaimStats()
  {
    $totalClaims = VoucherClaim::count();
    $redeemedCount = VoucherClaim::where('status', 'redeemed')->count();

    // Conversion Rate (Redeemed / Total)
    $conversionRate = $totalClaims > 0
      ? round(($redeemedCount / $totalClaims) * 100, 1)
      : 0;

    // Total Discount (Fixed Amount Only) - Estimate cost
    $totalCost = VoucherClaim::where('status', 'redeemed')
      ->where('claimed_discount_type', 'fixed')
      ->sum('claimed_discount_value');

    return [
      'total_claims' => $totalClaims,
      'redeemed_count' => $redeemedCount,
      'conversion_rate' => $conversionRate,
      'total_cost' => $totalCost
    ];
  }

  /**
   * Calculate stats for Program Trackers.
   * Supports optional filtering by specific program.
   */
  public function getTrackerStats($programId = null)
  {
    // 1. Base Query
    $query = UserProgressTracker::query();

    // 2. Apply Filter
    if ($programId) {
      $query->where('program_id', $programId);
    }

    // 3. Calculate Metrics
    $totalTrackers = (clone $query)->count();

    $activeCount = (clone $query)->where('status', 'in_progress')->count();

    $completedCount = (clone $query)->whereIn('status', ['completed', 'rewarded'])->count();

    // Completion Rate
    $completionRate = $totalTrackers > 0
      ? round(($completedCount / $totalTrackers) * 100, 1)
      : 0;

    // 4. Dynamic 4th Metric (Top Program OR Total Participants)
    $fourthMetricTitle = 'Top Program';
    $fourthMetricValue = '-';

    if ($programId) {
      // Case A: Specific Program Selected -> Show Total Participants
      $fourthMetricTitle = 'Total Participants';
      $fourthMetricValue = $totalTrackers;
    } else {
      // Case B: All Programs -> Find the most popular one
      // Group by program_id, count, order desc, take 1
      $topProgram = UserProgressTracker::select('program_id', DB::raw('count(*) as total'))
        ->groupBy('program_id')
        ->orderByDesc('total')
        ->with('program') // Load program name
        ->first();

      if ($topProgram && $topProgram->program) {
        $fourthMetricValue = $topProgram->program->name;
        // Optional: Show count in small text e.g. "Referral Drive (50 users)"
        // $fourthMetricValue .= " ({$topProgram->total})"; 
      }
    }

    return [
      'total_participants' => $totalTrackers,
      'active_participants' => $activeCount,
      'completed_count' => $completedCount,
      'completion_rate' => $completionRate,

      // Dynamic Data for the 4th Card
      'extra_metric_title' => $fourthMetricTitle,
      'extra_metric_value' => $fourthMetricValue,
    ];
  }
}
