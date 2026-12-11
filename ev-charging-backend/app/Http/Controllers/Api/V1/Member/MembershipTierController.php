<?php

namespace App\Http\Controllers\Api\V1\Member;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\V1\MembershipTierService;

class MembershipTierController extends Controller
{
    //
    public function __construct(protected MembershipTierService $membershipTierService) {}

    public function index(Request $request)
    {
        //
        try {
            $tiers = $this->membershipTierService->getAllActiveTiers();
            return response()->json([
                'message' => 'success',
                'data' => $tiers,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'error',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    public function myTier(Request $request)
    {
        try {
            $tier = $this->membershipTierService->getTierForMember(auth()->id());
            return response()->json([
                'message' => 'success',
                'data' => $tier,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'error',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
