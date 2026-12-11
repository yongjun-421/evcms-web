<?php

namespace App\Http\Controllers\Api\Admin\Promotion;

use App\Http\Controllers\Controller;
use App\Models\UserProgressTracker;
use App\Services\Admin\HistoryService;
use App\Services\Admin\VoucherService;
use App\Http\Resources\Admin\ProgramTrackerResource;
use Illuminate\Http\Request;


class ProgramTrackerController extends Controller
{
    public function __construct(protected HistoryService $historyService,  protected VoucherService $voucherService) {}

    public function index(Request $request)
    {
        $trackers = $this->historyService->listTrackers($request);
        return ProgramTrackerResource::collection($trackers);
    }

    public function show(UserProgressTracker $userProgressTracker) 
    {
        // Load details including logs
        $tracker = $this->historyService->getTrackerDetails($userProgressTracker);
        return new ProgramTrackerResource($tracker);
    }
    public function stats(Request $request)
    {
        // Get 'program_id' from query string (e.g., ?program_id=1)
        $programId = $request->input('program_id');

        return response()->json($this->historyService->getTrackerStats($programId));
    }

    /**
     * Manually retry reward issuance.
     * POST /api/admin/promotions/program-trackers/{id}/retry
     */
    public function retry($id)
    {
        $this->voucherService->retryReward($id);
        return response()->json(['message' => 'Reward issued successfully.']);
    }

    
}
