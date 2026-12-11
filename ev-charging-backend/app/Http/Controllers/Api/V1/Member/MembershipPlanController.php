<?php

namespace App\Http\Controllers\Api\V1\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\MembershipPlan\SubscribeRequest;
use App\Services\V1\MembershipPlanService;
use Illuminate\Http\Request;

class MembershipPlanController extends Controller
{

    public function __construct(protected MembershipPlanService $membershipPlanService) {}

    public function index(Request $request)
    {
        $plans = $this->membershipPlanService->getAllActivePlans();
        return response()->json([
            'message' => 'success',
            'data' => $plans,
        ]);
    }


    public function myPlan(Request $request)
    {
        try {
            $subscription = $this->membershipPlanService->getPlanForMember(auth()->id());
            return response()->json([
                'message' => 'success',
                'data' => $subscription,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'error',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function subscribe(SubscribeRequest $request)
    {
        $data = $request->validated();

        try {
            $planRecord = $this->membershipPlanService->subscribeToPlan(
                $request->user()->id,
                $data['membership_plan_id'],
                $data['payment_method'],
                $data['card_id'] ?? null
            );

            return response()->json([
                'message' => 'Subscription successful',
                'data' => $planRecord,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Subscription failed',
                'error' => $e->getMessage()
            ], 400);
        }
    }
}
