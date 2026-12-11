<?php

namespace App\Services\Admin;

use App\Models\MembershipPlanRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MembershipPlanRecordService
{
  public function listRecords(Request $request)
  {
    $query = MembershipPlanRecord::select('membership_plan_records.*')
      ->with('member');

    // 1. Search Logic
    if ($request->filled('search')) {
      $searchTerm = $request->input('search');

      $query->where(function ($q) use ($searchTerm) {
        // Local Search
        $q->where('plan_name', 'ilike', '%' . $searchTerm . '%')
          ->orWhere(DB::raw('CAST(membership_plan_records.id AS TEXT)'), 'ilike', '%' . $searchTerm . '%')

          // Related Search
          ->orWhereHas('member', function ($mq) use ($searchTerm) {
            $mq->where('full_name', 'ilike', '%' . $searchTerm . '%')
              ->orWhere('email', 'ilike', '%' . $searchTerm . '%')
              ->orWhere(DB::raw('CAST(id AS TEXT)'), 'ilike', '%' . $searchTerm . '%');
          });
      });
    }

    // 2. Sorting Logic
    $sortBy = $request->input('sortBy', 'created_at');
    $sortDirection = $request->input('sortDirection', 'desc');

    $sortMap = [
      'id' => 'membership_plan_records.id',
      'plan_name' => 'membership_plan_records.plan_name',
      'price_paid' => 'membership_plan_records.price_paid',
      'start_date' => 'membership_plan_records.start_date',
      'end_date' => 'membership_plan_records.end_date',
      // Related
      'username' => 'members.full_name',
      'member_id' => 'members.id',
    ];

    if (array_key_exists($sortBy, $sortMap)) {
      $dbColumn = $sortMap[$sortBy];

      if (str_contains($dbColumn, 'members.')) {
        $query->join('members', 'membership_plan_records.member_id', '=', 'members.id');
      }

      $query->orderBy($dbColumn, $sortDirection);
    } else {
      $query->orderBy('membership_plan_records.created_at', 'desc');
    }

    $perPage = $request->input('perPage', 10);
    return $query->paginate($perPage);
  }

  public function getRecordById($id)
  {
    return MembershipPlanRecord::with('member')->findOrFail($id);
  }


  /**
   * Calculate KPI metrics for Plan History.
   */
  public function getSummaryStats()
  {
    $now = Carbon::now();

    // 1. Total Revenue (All time)
    $totalRevenue = MembershipPlanRecord::sum('price_paid');

    // 2. Active Subscriptions
    // Active = Current time is within start and end date
    $activeCount = MembershipPlanRecord::whereDate('start_date', '<=', $now)
      ->whereDate('end_date', '>=', $now)
      ->distinct('member_id') 
      ->count('member_id');  

    // 3. New Today (Growth Momentum)
    $newToday = MembershipPlanRecord::whereDate('created_at', $now->toDateString())->count();

    // 4. Expiring Soon (Churn Risk)
    // Expires in the next 7 days AND is currently active
    $expiringSoon = MembershipPlanRecord::whereDate('end_date', '>', $now)
      ->whereDate('end_date', '<=', $now->copy()->addDays(7))
      ->count();

    return [
      'total_revenue' => $totalRevenue,
      'active_subscriptions' => $activeCount,
      'new_today' => $newToday,
      'expiring_soon' => $expiringSoon,
    ];
  }
}
