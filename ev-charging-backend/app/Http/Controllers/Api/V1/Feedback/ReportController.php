<?php

namespace App\Http\Controllers\Api\V1\Feedback;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Feedback\StoreStationReportRequest;
use Illuminate\Http\Request;
use App\Models\StationReport;

class ReportController extends Controller
{
    //
    public function store(StoreStationReportRequest $request)
    {
        //
        $data = $request->validated();
        $data['member_id'] = auth()->id();
        $report = StationReport::create($data);
        
        return response()->json($report, 200);
    }
}
