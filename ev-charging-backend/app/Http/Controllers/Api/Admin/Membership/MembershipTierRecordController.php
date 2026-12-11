<?php

namespace App\Http\Controllers\Api\Admin\Membership;

use App\Http\Controllers\Controller;
use App\Services\Admin\MembershipTierRecordService;
use App\Http\Resources\Admin\MembershipTierRecordResource;
use Illuminate\Http\Request;

class MembershipTierRecordController extends Controller
{
    public function __construct(protected MembershipTierRecordService $service) {}

    public function index(Request $request)
    {
        $records = $this->service->listRecords($request);
        return MembershipTierRecordResource::collection($records);
    }

    public function stats()
    {
        $stats = $this->service->getSummaryStats();
        return response()->json($stats);
    }
}
