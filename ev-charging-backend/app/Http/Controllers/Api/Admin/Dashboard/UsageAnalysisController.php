<?php

namespace App\Http\Controllers\Api\Admin\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Charger;
use App\Models\ChargingSession;
use Carbon\Carbon;

class UsageAnalysisController extends Controller
{
    /**
     * 1. Dashboard Stats (Top Cards)
     */
    public function getStats()
    {
        $total = Charger::count();

        // --- In Use ---
        $inUse = Charger::whereIn('status', [
            'Occupied', 'occupied', 
            'Charging', 'charging',
            'Reserved', 'reserved'
        ])->count();

        // --- Not Operational ---
        $notOperational = Charger::whereIn('status', [
            'Out of Order', 'out of order',
            'Maintenance', 'maintenance',
            'Faulted', 'faulted',
            'Offline', 'offline',
            'Unavailable', 'unavailable'
        ])->count();
        
        // --- Not In Use (Available) ---
        $notInUse = Charger::whereIn('status', [
            'Available', 'available'
        ])->count();

        return response()->json([
            'total' => $total,
            'in_use' => $inUse,
            'not_in_use' => $notInUse,
            'not_operational' => $notOperational,
        ]);
    }

    /**
     * 2. Usage Period Chart
     */
    public function getUsagePeriod(Request $request)
    {
        $period = $request->input('period', 'Month'); 
        $year = $request->input('year', date('Y'));
        $month = $request->input('month', 1); 

        $query = ChargingSession::whereYear('start_time', $year);

        if ($period !== 'Month' && $month) {
            $query->whereMonth('start_time', $month);
        }

        $result = [];

        if ($period === 'Month') {
            $dbData = $query->selectRaw('EXTRACT(MONTH FROM start_time) as label, COUNT(*) as value')
                            ->groupBy('label')
                            ->pluck('value', 'label'); 

            for ($i = 1; $i <= 12; $i++) {
                $result[] = [
                    'label' => (string)$i,
                    'value' => $dbData[$i] ?? 0 
                ];
            }
        } 
        elseif ($period === 'Day') {
            $dbData = $query->selectRaw('EXTRACT(DAY FROM start_time) as label, COUNT(*) as value')
                            ->groupBy('label')
                            ->pluck('value', 'label'); 

            $daysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;

            for ($i = 1; $i <= $daysInMonth; $i++) {
                $result[] = [
                    'label' => (string)$i,
                    'value' => $dbData[$i] ?? 0
                ];
            }
        }
        else {
            // Week View
            $result = $query->selectRaw('EXTRACT(WEEK FROM start_time) as label, COUNT(*) as value')
                          ->groupBy('label')->orderBy('label')->get();
        }
        
        return response()->json($result);
    }

    /**
     * 3. Peak Hour Analysis
     */
    public function getPeakHours()
    {
        $data = ChargingSession::selectRaw('EXTRACT(HOUR FROM start_time) as hour, COUNT(*) as count')
            ->groupBy('hour')->orderBy('hour')->get();

        $formattedData = array_fill(0, 24, 0);
        foreach ($data as $row) {
            $formattedData[(int)$row->hour] = $row->count;
        }

        return response()->json([
            'labels' => array_map(fn($h) => sprintf("%02d:00", $h), array_keys($formattedData)),
            'data' => array_values($formattedData)
        ]);
    }

    /**
     * 4. Peak Usage by Location
     */
    public function getPeakUsageByLocation()
    {
        $data = DB::table('charging_sessions')
            ->join('chargers', 'charging_sessions.charger_id', '=', 'chargers.id')
            ->join('stations', 'chargers.station_id', '=', 'stations.id')
            ->select('stations.name as location', DB::raw('SUM(charging_sessions.energy_consumed) as total_kwh'))
            ->groupBy('stations.name')
            ->orderByDesc('total_kwh')
            ->get();

        return response()->json($data);
    }

    /**
     * 5. Charger Details Table
     */
    public function getChargerDetails()
    {
        $chargers = Charger::with(['station', 'chargingSessions'])->get();

        $chargers->transform(function ($charger) {
            
            // Peak Hour
            $peakHourData = DB::table('charging_sessions')
                ->where('charger_id', $charger->id)
                ->selectRaw('EXTRACT(HOUR FROM start_time) as hour, COUNT(*) as count')
                ->groupBy('hour')
                ->orderByDesc('count')
                ->first();

            $peakHourString = $peakHourData 
                ? sprintf("%02d:00 - %02d:00", $peakHourData->hour, $peakHourData->hour + 1)
                : 'No Data';

            // Daily Usage
            $dailyUsage = $charger->chargingSessions()
                ->where(function($q) {
                    $q->whereDate('start_time', Carbon::today())
                      ->orWhere('status', 'Charging')
                      ->orWhere('status', 'Active');
                })
                ->count();

            // Status Logic (Check both raw Status and Calculated Usage)
            $statusCheck = strtolower($charger->status);
            
            if (in_array($statusCheck, ['out of order', 'maintenance', 'faulted', 'offline'])) {
                $status = 'Out of Order'; 
            } else {
                if ($dailyUsage < 3) $status = 'Underused';
                elseif ($dailyUsage > 8) $status = 'Overused';
                else $status = 'Normal';
            }

            $fullAddress = $charger->station ? $charger->station->address : 'Unknown Address';
            $shortLocation = 'Unknown';

            if ($fullAddress !== 'Unknown Address') {
                $parts = explode(',', $fullAddress);
                $lastPart = trim(end($parts)); 
                $shortLocation = trim(preg_replace('/[0-9]+/', '', $lastPart));
            }

            return [
                'id' => $charger->id,
                'charger_id' => $charger->id,
                'station_name' => $charger->station ? $charger->station->name : 'Unknown Station',
                'location' => $shortLocation, 
                'full_address' => $fullAddress,
                'daily_usage' => $dailyUsage,
                'total_usage' => $charger->chargingSessions->count(),
                'peak_hours' => $peakHourString,
                'status' => $status,
            ];
        });

        return response()->json($chargers);
    }

    /**
     * 6. Get Available Years
     */
    public function getAvailableYears()
    {
        $years = ChargingSession::selectRaw('EXTRACT(YEAR FROM start_time) as year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');

        if ($years->isEmpty()) {
            return response()->json([date('Y')]);
        }

        return response()->json($years);
    }
}