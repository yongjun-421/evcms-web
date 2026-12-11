<?php

namespace App\Services\Admin;

use App\Models\MembershipTierRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class MembershipTierRecordService
{
  public function listRecords(Request $request)
  {
    // 1. Start query and Select columns to avoid collision during Join
    $query = MembershipTierRecord::select('membership_tier_records.*')
      ->with('member'); // Eager load for display

    // 2. Search Logic (Improved & Crash-Proof)
    if ($request->filled('search')) {
      $searchTerm = $request->input('search');

      $query->where(function ($q) use ($searchTerm) {
        // Search Local Columns
        $q->where('tier_name', 'ilike', '%' . $searchTerm . '%')
          ->orWhere(DB::raw('CAST(membership_tier_records.id AS TEXT)'), 'ilike', '%' . $searchTerm . '%')

          // Search Related Member Columns
          ->orWhereHas('member', function ($mq) use ($searchTerm) {
            $mq->where('full_name', 'ilike', '%' . $searchTerm . '%')
              ->orWhere('email', 'ilike', '%' . $searchTerm . '%')
              ->orWhere(DB::raw('CAST(id AS TEXT)'), 'ilike', '%' . $searchTerm . '%');
          });
      });
    }

    // 3. Sorting Logic (Advanced with Joins)
    $sortBy = $request->input('sortBy', 'start_date'); // Default sort
    $sortDirection = $request->input('sortDirection', 'desc');

    // Mapping frontend sort keys to database columns
    $sortMap = [
      'id' => 'membership_tier_records.id',
      'tier_name' => 'membership_tier_records.tier_name',
      'start_date' => 'membership_tier_records.start_date',
      'end_date' => 'membership_tier_records.end_date',
      // Related columns require joining tables
      'username' => 'members.full_name',
      'member_id' => 'members.id',
    ];

    if (array_key_exists($sortBy, $sortMap)) {
      $dbColumn = $sortMap[$sortBy];

      // If sorting by a related column (members table), we must JOIN it.
      if (str_contains($dbColumn, 'members.')) {
        $query->join('members', 'membership_tier_records.member_id', '=', 'members.id');
      }

      $query->orderBy($dbColumn, $sortDirection);
    } else {
      // Fallback default
      $query->orderBy('membership_tier_records.start_date', 'desc');
    }

    $perPage = $request->input('perPage', 10);
    return $query->paginate($perPage);
  }



  /**
   * Calculate KPI metrics for Tier History.
   * Updated to include full tier distribution.
   */
  public function getSummaryStats()
  {
    // "Current" means the record has no end_date
    $currentQuery = MembershipTierRecord::whereNull('end_date');

    // 1. Total Tiered Members
    $totalMembers = (clone $currentQuery)->distinct('member_id')->count('member_id');

    // 2. Recent Upgrades (This Month)
    $recentActivity = MembershipTierRecord::whereMonth('created_at', \Carbon\Carbon::now()->month)
      ->whereYear('created_at', \Carbon\Carbon::now()->year)
      ->count();

    // 3. Tier Distribution (Group By)
    $distribution = MembershipTierRecord::whereNull('end_date')
      ->join('membership_tiers', 'membership_tier_records.membership_tier_id', '=', 'membership_tiers.id')
      ->select('membership_tiers.name', \Illuminate\Support\Facades\DB::raw('count(*) as count'))
      ->groupBy('membership_tiers.name')
      ->pluck('count', 'name')
      ->toArray();

    return [
      'total_members' => $totalMembers,
      'recent_activity' => $recentActivity,
      'distribution' => $distribution, 
    ];
  }
}
