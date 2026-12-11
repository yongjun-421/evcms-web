<?php

namespace App\Http\Controllers\Api\Admin\Membership;

use App\Http\Controllers\Controller;
use App\Services\Admin\MembershipPlanRecordService;
use App\Http\Resources\Admin\MembershipPlanRecordResource;
use App\Models\MembershipPlanRecord; 
use Illuminate\Http\Request;

class MembershipPlanRecordController extends Controller
{
    public function __construct(protected MembershipPlanRecordService $service) {}

    public function index(Request $request)
    {
        $records = $this->service->listRecords($request);
        return MembershipPlanRecordResource::collection($records);
    }

    public function show($id)
    {
        $record = $this->service->getRecordById((int)$id);
        return new MembershipPlanRecordResource($record);
    }

    public function stats()
    {
        $stats = $this->service->getSummaryStats();
        return response()->json($stats);
    }
}
