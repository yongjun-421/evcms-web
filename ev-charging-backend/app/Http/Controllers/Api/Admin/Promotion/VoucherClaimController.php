<?php

namespace App\Http\Controllers\Api\Admin\Promotion;

use App\Http\Controllers\Controller;
use App\Models\VoucherClaim;
use App\Services\Admin\HistoryService;
use App\Http\Resources\Admin\VoucherClaimResource;
use Illuminate\Http\Request;

class VoucherClaimController extends Controller
{
    public function __construct(protected HistoryService $historyService) {}

    public function index(Request $request)
    {
        $claims = $this->historyService->listClaims($request);
        return VoucherClaimResource::collection($claims);
    }

    public function show(VoucherClaim $voucherClaim)
    {
        $voucherClaim->load('member');
        return new VoucherClaimResource($voucherClaim);
    }

    public function stats()
    {
        return response()->json($this->historyService->getClaimStats());
    }
}
