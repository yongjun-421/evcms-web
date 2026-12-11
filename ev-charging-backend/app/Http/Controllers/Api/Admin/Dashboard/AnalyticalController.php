<?php

namespace App\Http\Controllers\Api\Admin\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\ChargingSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AnalyticalController extends Controller
{
    public function index(): JsonResponse
    {
        // 1. TOP CARDS (current year only) + Year-over-Year comparisons
        $currentYear = Carbon::now()->year;
        $lastYear = Carbon::now()->subYear()->year;

        // Current year totals
        $totalRevenue = ChargingSession::whereYear('start_time', $currentYear)->sum('cost');
        $totalEnergy = ChargingSession::whereYear('start_time', $currentYear)->sum('energy_consumed');
        $totalSessions = ChargingSession::whereYear('start_time', $currentYear)->count();

        // Last year totals (for YOY comparisons)
        $lastTotalRevenue = ChargingSession::whereYear('start_time', $lastYear)->sum('cost');
        $lastTotalEnergy = ChargingSession::whereYear('start_time', $lastYear)->sum('energy_consumed');
        $lastTotalSessions = ChargingSession::whereYear('start_time', $lastYear)->count();

        // Maintenance costs (use maintenances.start_date)
        $maintenanceThisYear = DB::table('maintenances')->whereYear('start_date', $currentYear)->sum('cost');
        $maintenanceLastYear = DB::table('maintenances')->whereYear('start_date', $lastYear)->sum('cost');

        // Helper for percent change (returns signed percent rounded to 1 decimal)
        $percentChange = function ($current, $previous) {
            if ($previous == 0) {
                return $current > 0 ? 100.0 : 0.0;
            }
            return round((($current - $previous) / $previous) * 100, 1);
        };

        $revenueChange = $percentChange($totalRevenue, $lastTotalRevenue);
        $energyChange = $percentChange($totalEnergy, $lastTotalEnergy);
        $sessionsChange = $percentChange($totalSessions, $lastTotalSessions);
        $maintenanceChange = $percentChange($maintenanceThisYear, $maintenanceLastYear);

        $getMonthlyData = function ($year) {
            $monthlyCounts = ChargingSession::select(
                DB::raw('EXTRACT(MONTH FROM start_time) as month'),
                DB::raw('count(*) as count')
            )
            ->whereYear('start_time', $year)
            ->groupBy('month')
            ->pluck('count', 'month')
            ->toArray();

            $data = [];
            for ($m = 1; $m <= 12; $m++) {
                $data[] = $monthlyCounts[$m] ?? 0;
            }
            return $data;
        };

        $currentYearData = $getMonthlyData($currentYear);
        $lastYearData = $getMonthlyData($lastYear);

        // 3. WEEKLY USAGE (Last 7 Days)
        // Generate all 7 days explicitly to ensure we only show past week data
        $weeklyData = [];
        $energyLabels = [];
        $energyValues = [];
        
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->startOfDay();
            $energyLabels[] = $date->format('D');
            
            $totalKwh = ChargingSession::where('start_time', '>=', $date)
                ->where('start_time', '<', $date->copy()->addDay())
                ->sum('energy_consumed');
            
            $energyValues[] = $totalKwh ?? 0;
        }

        // 4. CHARGER STATUS DISTRIBUTION
        $rawStatus = DB::table('chargers')
            ->select(DB::raw('LOWER(status) as status'), DB::raw('count(*) as total'))
            ->groupBy(DB::raw('LOWER(status)'))
            ->pluck('total', 'status');
            
        $statusCounts = [
            $rawStatus['available'] ?? 0,
            ($rawStatus['occupied'] ?? 0) + ($rawStatus['charging'] ?? 0) + ($rawStatus['busy'] ?? 0),
            ($rawStatus['offline'] ?? 0) + ($rawStatus['out of order'] ?? 0) + ($rawStatus['maintenance'] ?? 0)
        ];

        // 5. LIVE CHARGERS TABLE
        $liveChargers = DB::table('chargers')
            ->join('stations', 'chargers.station_id', '=', 'stations.id')
            ->select(
                'chargers.id', 
                'stations.name as name', 
                'stations.address as location', 
                'chargers.connector_type as type', 
                'chargers.status'
            )
            ->orderBy('chargers.id')
            ->get();

        // 6. LOCATION DATA
        $locationData = DB::table('charging_sessions')
            ->join('chargers', 'charging_sessions.charger_id', '=', 'chargers.id')
            ->join('stations', 'chargers.station_id', '=', 'stations.id')
            ->select(
                'stations.name', 
                DB::raw('count(DISTINCT charging_sessions.member_id) as distinct_users')
            )
            ->whereYear('charging_sessions.start_time', $currentYear)
            ->whereNotNull('charging_sessions.member_id')
            ->groupBy('stations.name')
            ->orderByDesc('distinct_users')
            ->limit(10) 
            ->get();

        $data = [
            'revenue' => number_format($totalRevenue, 2),
            'revenue_change' => $revenueChange,
            'maintenance_cost' => number_format($maintenanceThisYear, 2),
            'maintenance_change' => $maintenanceChange,
            'sessions' => $totalSessions,
            'sessions_change' => $sessionsChange,
            'energy_used' => number_format($totalEnergy, 0),
            'energy_change' => $energyChange,
            'active_users_trend' => [
                'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                'datasets' => [
                    [
                        'label' => "This Year ($currentYear)",
                        'data' => $currentYearData,
                        'borderColor' => '#3b82f6',
                        'backgroundColor' => 'rgba(59, 130, 246, 0.2)',
                    ],
                    [
                        'label' => "Last Year ($lastYear)",
                        'data' => $lastYearData,
                        'borderColor' => '#9ca3af',
                        'backgroundColor' => 'rgba(156, 163, 175, 0.2)',
                        'borderDash' => [5, 5]
                    ]
                ]
            ],
            'weekly_usage' => [
                'labels' => $energyLabels,
                'data' => $energyValues
            ],
            'charger_status_distribution' => [
                'labels' => ['Available', 'Busy', 'Offline'],
                'data' => $statusCounts
            ],
            'users_by_location' => [
                'labels' => $locationData->pluck('name'),
                'data' => $locationData->pluck('distinct_users')
            ],
            'live_chargers' => $liveChargers
        ];

        return response()->json(['data' => $data]);
    }

    public function comparativeAnalytics(): JsonResponse
    {
        $data = [
            'daily' => $this->getDailyAnalytics(),
            'weekly' => $this->getWeeklyAnalytics(),
            'monthly' => $this->getMonthlyAnalytics(),
            'quarterly' => $this->getQuarterlyAnalytics(),
            'yearly' => $this->getYearlyAnalytics(),
        ];

        return response()->json(['data' => $data]);
    }

    private function getDailyAnalytics(): array
    {
        $labels = [];
        $revenueToday = [];
        $revenueYesterday = [];
        $growthPercentages = [];
        $sessionsToday = [];
        $sessionsYesterday = [];
        $sessionsGrowth = [];
        $energyToday = [];
        $energyYesterday = [];
        $energyGrowthPerc = [];

        $today = Carbon::now()->startOfDay();
        $yesterday = Carbon::now()->subDay()->startOfDay();

        // Every hour of the day (0-23)
        for ($hour = 0; $hour < 24; $hour++) {
            $labels[] = sprintf('%02d:00', $hour);

            // Today's data for this hour
            $todayStart = $today->copy()->setHour($hour)->setMinute(0)->setSecond(0);
            $todayEnd = $todayStart->copy()->addHour();
            
            $dayRev = ChargingSession::where('start_time', '>=', $todayStart)
                ->where('start_time', '<', $todayEnd)
                ->sum('cost');
            $dayRev = $dayRev ?? 0;
            
            $daySess = ChargingSession::where('start_time', '>=', $todayStart)
                ->where('start_time', '<', $todayEnd)
                ->count();
            
            $dayEn = ChargingSession::where('start_time', '>=', $todayStart)
                ->where('start_time', '<', $todayEnd)
                ->sum('energy_consumed');
            $dayEn = $dayEn ?? 0;

            // Yesterday's data for the same hour
            $yesterdayStart = $yesterday->copy()->setHour($hour)->setMinute(0)->setSecond(0);
            $yesterdayEnd = $yesterdayStart->copy()->addHour();
            
            $yestRev = ChargingSession::where('start_time', '>=', $yesterdayStart)
                ->where('start_time', '<', $yesterdayEnd)
                ->sum('cost');
            $yestRev = $yestRev ?? 0;
            
            $yestSess = ChargingSession::where('start_time', '>=', $yesterdayStart)
                ->where('start_time', '<', $yesterdayEnd)
                ->count();
            
            $yestEn = ChargingSession::where('start_time', '>=', $yesterdayStart)
                ->where('start_time', '<', $yesterdayEnd)
                ->sum('energy_consumed');
            $yestEn = $yestEn ?? 0;

            // Calculate growth
            $revGrowth = $yestRev == 0 ? ($dayRev > 0 ? 100 : 0) : round((($dayRev - $yestRev) / $yestRev) * 100, 1);
            $sessGrowth = $yestSess == 0 ? ($daySess > 0 ? 100 : 0) : round((($daySess - $yestSess) / $yestSess) * 100, 1);
            $enGrowth = $yestEn == 0 ? ($dayEn > 0 ? 100 : 0) : round((($dayEn - $yestEn) / $yestEn) * 100, 1);

            $revenueToday[] = round($dayRev, 2);
            $revenueYesterday[] = round($yestRev, 2);
            $growthPercentages[] = $revGrowth;
            $sessionsToday[] = $daySess;
            $sessionsYesterday[] = $yestSess;
            $sessionsGrowth[] = $sessGrowth;
            $energyToday[] = round($dayEn, 2);
            $energyYesterday[] = round($yestEn, 2);
            $energyGrowthPerc[] = $enGrowth;
        }

        return [
            'headers' => ['Hour', 'Revenue (Today)', 'Revenue (Yesterday)', 'Growth %', 'Sessions (Today)', 'Sessions (Yesterday)', 'Change %', 'Energy kWh (Today)', 'Energy kWh (Yesterday)', 'kWh Change %'],
            'rows' => array_map(function ($label, $revT, $revY, $revG, $sessT, $sessY, $sessG, $enT, $enY, $enG) {
                return [$label, 'RM' . $revT, 'RM' . $revY, $revG . '%', $sessT, $sessY, $sessG . '%', $enT, $enY, $enG . '%'];
            }, $labels, $revenueToday, $revenueYesterday, $growthPercentages, $sessionsToday, $sessionsYesterday, $sessionsGrowth, $energyToday, $energyYesterday, $energyGrowthPerc)
        ];
    }

    private function getWeeklyAnalytics(): array
    {
        $labels = [];
        $revenueThisWeek = [];
        $revenueLastWeek = [];
        $revenueGrowth = [];
        $sessionsThisWeek = [];
        $sessionsLastWeek = [];
        $sessionsGrowth = [];
        $energyThisWeek = [];
        $energyLastWeek = [];
        $energyGrowth = [];

        // Get past 4 weeks
        for ($i = 3; $i >= 0; $i--) {
            $weekStart = Carbon::now()->subWeeks($i)->startOfWeek();
            $weekEnd = $weekStart->copy()->addDays(6)->endOfDay();
            $prevWeekStart = $weekStart->copy()->subWeeks(1)->startOfWeek();
            $prevWeekEnd = $prevWeekStart->copy()->addDays(6)->endOfDay();
            
            $labels[] = 'Week ' . ($i + 1) . ' (' . $weekStart->format('M d') . ')';
            
            // Current week
            $twRevenue = ChargingSession::where('start_time', '>=', $weekStart)
                ->where('start_time', '<=', $weekEnd)
                ->sum('cost');
            $twRevenue = $twRevenue ?? 0;
            
            $twSessions = ChargingSession::where('start_time', '>=', $weekStart)
                ->where('start_time', '<=', $weekEnd)
                ->count();
            
            $twEnergy = ChargingSession::where('start_time', '>=', $weekStart)
                ->where('start_time', '<=', $weekEnd)
                ->sum('energy_consumed');
            $twEnergy = $twEnergy ?? 0;
            
            // Previous week
            $lwRevenue = ChargingSession::where('start_time', '>=', $prevWeekStart)
                ->where('start_time', '<=', $prevWeekEnd)
                ->sum('cost');
            $lwRevenue = $lwRevenue ?? 0;
            
            $lwSessions = ChargingSession::where('start_time', '>=', $prevWeekStart)
                ->where('start_time', '<=', $prevWeekEnd)
                ->count();
            
            $lwEnergy = ChargingSession::where('start_time', '>=', $prevWeekStart)
                ->where('start_time', '<=', $prevWeekEnd)
                ->sum('energy_consumed');
            $lwEnergy = $lwEnergy ?? 0;

            // Calculate growth
            $revGrowth = $lwRevenue == 0 ? ($twRevenue > 0 ? 100 : 0) : round((($twRevenue - $lwRevenue) / $lwRevenue) * 100, 1);
            $sessGrowth = $lwSessions == 0 ? ($twSessions > 0 ? 100 : 0) : round((($twSessions - $lwSessions) / $lwSessions) * 100, 1);
            $enGrowth = $lwEnergy == 0 ? ($twEnergy > 0 ? 100 : 0) : round((($twEnergy - $lwEnergy) / $lwEnergy) * 100, 1);

            $revenueThisWeek[] = round($twRevenue, 2);
            $revenueLastWeek[] = round($lwRevenue, 2);
            $revenueGrowth[] = $revGrowth;
            $sessionsThisWeek[] = $twSessions;
            $sessionsLastWeek[] = $lwSessions;
            $sessionsGrowth[] = $sessGrowth;
            $energyThisWeek[] = round($twEnergy, 2);
            $energyLastWeek[] = round($lwEnergy, 2);
            $energyGrowth[] = $enGrowth;
        }

        return [
            'headers' => ['Week', 'Revenue (TW)', 'Revenue (LW)', 'Growth %', 'Sessions (TW)', 'Sessions (LW)', 'Change %', 'Energy kWh (TW)', 'Energy kWh (LW)', 'kWh Change %'],
            'rows' => array_map(function ($label, $revTW, $revLW, $revG, $sessTW, $sessLW, $sessG, $enTW, $enLW, $enG) {
                return [$label, 'RM' . $revTW, 'RM' . $revLW, $revG . '%', $sessTW, $sessLW, $sessG . '%', $enTW, $enLW, $enG . '%'];
            }, $labels, $revenueThisWeek, $revenueLastWeek, $revenueGrowth, $sessionsThisWeek, $sessionsLastWeek, $sessionsGrowth, $energyThisWeek, $energyLastWeek, $energyGrowth)
        ];
    }

    private function getMonthlyAnalytics(): array
    {
        $labels = [];
        $revenueThisMonth = [];
        $revenueLastMonth = [];
        $revenueGrowth = [];
        $sessionsThisMonth = [];
        $sessionsLastMonth = [];
        $sessionsGrowth = [];
        $energyThisMonth = [];
        $energyLastMonth = [];
        $energyGrowth = [];

        // Get all 12 months of current year
        for ($month = 1; $month <= 12; $month++) {
            $monthStart = Carbon::create(Carbon::now()->year, $month, 1)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();
            $prevMonthStart = $monthStart->copy()->subYear()->startOfMonth();
            $prevMonthEnd = $prevMonthStart->copy()->endOfMonth();
            
            $labels[] = $monthStart->format('M');
            
            // Current month
            $tmRevenue = ChargingSession::where('start_time', '>=', $monthStart)
                ->where('start_time', '<=', $monthEnd)
                ->sum('cost');
            $tmRevenue = $tmRevenue ?? 0;
            
            $tmSessions = ChargingSession::where('start_time', '>=', $monthStart)
                ->where('start_time', '<=', $monthEnd)
                ->count();
            
            $tmEnergy = ChargingSession::where('start_time', '>=', $monthStart)
                ->where('start_time', '<=', $monthEnd)
                ->sum('energy_consumed');
            $tmEnergy = $tmEnergy ?? 0;
            
            // Last year same month
            $lmRevenue = ChargingSession::where('start_time', '>=', $prevMonthStart)
                ->where('start_time', '<=', $prevMonthEnd)
                ->sum('cost');
            $lmRevenue = $lmRevenue ?? 0;
            
            $lmSessions = ChargingSession::where('start_time', '>=', $prevMonthStart)
                ->where('start_time', '<=', $prevMonthEnd)
                ->count();
            
            $lmEnergy = ChargingSession::where('start_time', '>=', $prevMonthStart)
                ->where('start_time', '<=', $prevMonthEnd)
                ->sum('energy_consumed');
            $lmEnergy = $lmEnergy ?? 0;

            // Calculate growth
            $revGrowth = $lmRevenue == 0 ? ($tmRevenue > 0 ? 100 : 0) : round((($tmRevenue - $lmRevenue) / $lmRevenue) * 100, 1);
            $sessGrowth = $lmSessions == 0 ? ($tmSessions > 0 ? 100 : 0) : round((($tmSessions - $lmSessions) / $lmSessions) * 100, 1);
            $enGrowth = $lmEnergy == 0 ? ($tmEnergy > 0 ? 100 : 0) : round((($tmEnergy - $lmEnergy) / $lmEnergy) * 100, 1);

            $revenueThisMonth[] = round($tmRevenue, 2);
            $revenueLastMonth[] = round($lmRevenue, 2);
            $revenueGrowth[] = $revGrowth;
            $sessionsThisMonth[] = $tmSessions;
            $sessionsLastMonth[] = $lmSessions;
            $sessionsGrowth[] = $sessGrowth;
            $energyThisMonth[] = round($tmEnergy, 2);
            $energyLastMonth[] = round($lmEnergy, 2);
            $energyGrowth[] = $enGrowth;
        }

        return [
            'headers' => ['Month', 'Revenue (TM)', 'Revenue (LM)', 'Growth %', 'Sessions (TM)', 'Sessions (LM)', 'Change %', 'Energy kWh (TM)', 'Energy kWh (LM)', 'kWh Change %'],
            'rows' => array_map(function ($label, $revTM, $revLM, $revG, $sessTM, $sessLM, $sessG, $enTM, $enLM, $enG) {
                return [$label, 'RM' . $revTM, 'RM' . $revLM, $revG . '%', $sessTM, $sessLM, $sessG . '%', $enTM, $enLM, $enG . '%'];
            }, $labels, $revenueThisMonth, $revenueLastMonth, $revenueGrowth, $sessionsThisMonth, $sessionsLastMonth, $sessionsGrowth, $energyThisMonth, $energyLastMonth, $energyGrowth)
        ];
    }

    private function getQuarterlyAnalytics(): array
    {
        $labels = [];
        $revenueThisQuarter = [];
        $revenuePriorQuarter = [];
        $revenueGrowth = [];
        $sessionsThisQuarter = [];
        $sessionsPriorQuarter = [];
        $sessionsGrowth = [];
        $energyThisQuarter = [];
        $energyPriorQuarter = [];
        $energyGrowth = [];

        $currentYear = Carbon::now()->year;
        $currentQuarter = ceil(Carbon::now()->month / 3);

        // Get past 4 quarters
        for ($q = 3; $q >= 0; $q--) {
            $quarterNum = $currentQuarter - $q;
            $year = $currentYear;
            
            // Adjust year and quarter if necessary
            if ($quarterNum <= 0) {
                $quarterNum += 4;
                $year--;
            }
            
            $startMonth = ($quarterNum - 1) * 3 + 1;
            $endMonth = $startMonth + 2;
            
            $quarterStart = Carbon::create($year, $startMonth, 1)->startOfMonth();
            $quarterEnd = Carbon::create($year, $endMonth, 1)->endOfMonth();
            
            $prevYear = $year - 1;
            $priorQuarterStart = Carbon::create($prevYear, $startMonth, 1)->startOfMonth();
            $priorQuarterEnd = Carbon::create($prevYear, $endMonth, 1)->endOfMonth();
            
            $labels[] = 'Q' . $quarterNum . ' ' . $year;
            
            // Current quarter
            $tqRevenue = ChargingSession::where('start_time', '>=', $quarterStart)
                ->where('start_time', '<=', $quarterEnd)
                ->sum('cost');
            $tqRevenue = $tqRevenue ?? 0;
            
            $tqSessions = ChargingSession::where('start_time', '>=', $quarterStart)
                ->where('start_time', '<=', $quarterEnd)
                ->count();
            
            $tqEnergy = ChargingSession::where('start_time', '>=', $quarterStart)
                ->where('start_time', '<=', $quarterEnd)
                ->sum('energy_consumed');
            $tqEnergy = $tqEnergy ?? 0;
            
            // Prior year same quarter
            $pqRevenue = ChargingSession::where('start_time', '>=', $priorQuarterStart)
                ->where('start_time', '<=', $priorQuarterEnd)
                ->sum('cost');
            $pqRevenue = $pqRevenue ?? 0;
            
            $pqSessions = ChargingSession::where('start_time', '>=', $priorQuarterStart)
                ->where('start_time', '<=', $priorQuarterEnd)
                ->count();
            
            $pqEnergy = ChargingSession::where('start_time', '>=', $priorQuarterStart)
                ->where('start_time', '<=', $priorQuarterEnd)
                ->sum('energy_consumed');
            $pqEnergy = $pqEnergy ?? 0;

            // Calculate growth
            $revGrowth = $pqRevenue == 0 ? ($tqRevenue > 0 ? 100 : 0) : round((($tqRevenue - $pqRevenue) / $pqRevenue) * 100, 1);
            $sessGrowth = $pqSessions == 0 ? ($tqSessions > 0 ? 100 : 0) : round((($tqSessions - $pqSessions) / $pqSessions) * 100, 1);
            $enGrowth = $pqEnergy == 0 ? ($tqEnergy > 0 ? 100 : 0) : round((($tqEnergy - $pqEnergy) / $pqEnergy) * 100, 1);

            $revenueThisQuarter[] = round($tqRevenue, 2);
            $revenuePriorQuarter[] = round($pqRevenue, 2);
            $revenueGrowth[] = $revGrowth;
            $sessionsThisQuarter[] = $tqSessions;
            $sessionsPriorQuarter[] = $pqSessions;
            $sessionsGrowth[] = $sessGrowth;
            $energyThisQuarter[] = round($tqEnergy, 2);
            $energyPriorQuarter[] = round($pqEnergy, 2);
            $energyGrowth[] = $enGrowth;
        }

        return [
            'headers' => ['Quarter', 'Revenue (TQ)', 'Revenue (PQ)', 'Growth %', 'Sessions (TQ)', 'Sessions (PQ)', 'Change %', 'Energy kWh (TQ)', 'Energy kWh (PQ)', 'kWh Change %'],
            'rows' => array_map(function ($label, $revTQ, $revPQ, $revG, $sessTQ, $sessPQ, $sessG, $enTQ, $enPQ, $enG) {
                return [$label, 'RM' . $revTQ, 'RM' . $revPQ, $revG . '%', $sessTQ, $sessPQ, $sessG . '%', $enTQ, $enPQ, $enG . '%'];
            }, $labels, $revenueThisQuarter, $revenuePriorQuarter, $revenueGrowth, $sessionsThisQuarter, $sessionsPriorQuarter, $sessionsGrowth, $energyThisQuarter, $energyPriorQuarter, $energyGrowth)
        ];
    }

    private function getYearlyAnalytics(): array
    {
        $labels = [];
        $revenueYear = [];
        $revenuePriorYear = [];
        $revenueGrowth = [];
        $sessionsYear = [];
        $sessionsPriorYear = [];
        $sessionsGrowth = [];
        $energyYear = [];
        $energyPriorYear = [];
        $energyGrowth = [];

        // Get years that have data
        $yearsWithData = ChargingSession::selectRaw('EXTRACT(YEAR FROM start_time) as year')
            ->distinct()
            ->orderByRaw('EXTRACT(YEAR FROM start_time) DESC')
            ->pluck('year')
            ->toArray();

        // Only process years that have data
        foreach ($yearsWithData as $year) {
            $yearStart = Carbon::create($year, 1, 1)->startOfYear();
            $yearEnd = Carbon::create($year, 12, 31)->endOfYear();
            $priorYear = $year - 1;
            $priorYearStart = Carbon::create($priorYear, 1, 1)->startOfYear();
            $priorYearEnd = Carbon::create($priorYear, 12, 31)->endOfYear();
            
            $labels[] = (string) $year;
            
            // Current year
            $yRevenue = ChargingSession::where('start_time', '>=', $yearStart)
                ->where('start_time', '<=', $yearEnd)
                ->sum('cost');
            $yRevenue = $yRevenue ?? 0;
            
            $ySessions = ChargingSession::where('start_time', '>=', $yearStart)
                ->where('start_time', '<=', $yearEnd)
                ->count();
            
            $yEnergy = ChargingSession::where('start_time', '>=', $yearStart)
                ->where('start_time', '<=', $yearEnd)
                ->sum('energy_consumed');
            $yEnergy = $yEnergy ?? 0;
            
            // Prior year
            $pyRevenue = ChargingSession::where('start_time', '>=', $priorYearStart)
                ->where('start_time', '<=', $priorYearEnd)
                ->sum('cost');
            $pyRevenue = $pyRevenue ?? 0;
            
            $pySessions = ChargingSession::where('start_time', '>=', $priorYearStart)
                ->where('start_time', '<=', $priorYearEnd)
                ->count();
            
            $pyEnergy = ChargingSession::where('start_time', '>=', $priorYearStart)
                ->where('start_time', '<=', $priorYearEnd)
                ->sum('energy_consumed');
            $pyEnergy = $pyEnergy ?? 0;

            // Calculate growth
            $revGrowth = $pyRevenue == 0 ? ($yRevenue > 0 ? 100 : 0) : round((($yRevenue - $pyRevenue) / $pyRevenue) * 100, 1);
            $sessGrowth = $pySessions == 0 ? ($ySessions > 0 ? 100 : 0) : round((($ySessions - $pySessions) / $pySessions) * 100, 1);
            $enGrowth = $pyEnergy == 0 ? ($yEnergy > 0 ? 100 : 0) : round((($yEnergy - $pyEnergy) / $pyEnergy) * 100, 1);

            $revenueYear[] = round($yRevenue, 2);
            $revenuePriorYear[] = round($pyRevenue, 2);
            $revenueGrowth[] = $revGrowth;
            $sessionsYear[] = $ySessions;
            $sessionsPriorYear[] = $pySessions;
            $sessionsGrowth[] = $sessGrowth;
            $energyYear[] = round($yEnergy, 2);
            $energyPriorYear[] = round($pyEnergy, 2);
            $energyGrowth[] = $enGrowth;
        }

        return [
            'headers' => ['Year', 'Revenue (Year)', 'Revenue (Prior Year)', 'Growth %', 'Sessions (Year)', 'Sessions (Prior Year)', 'Change %', 'Energy kWh (Year)', 'Energy kWh (Prior Year)', 'kWh Change %'],
            'rows' => array_map(function ($label, $revY, $revPY, $revG, $sessY, $sessPY, $sessG, $enY, $enPY, $enG) {
                return [$label, 'RM' . $revY, 'RM' . $revPY, $revG . '%', $sessY, $sessPY, $sessG . '%', $enY, $enPY, $enG . '%'];
            }, $labels, $revenueYear, $revenuePriorYear, $revenueGrowth, $sessionsYear, $sessionsPriorYear, $sessionsGrowth, $energyYear, $energyPriorYear, $energyGrowth)
        ];
    }
}