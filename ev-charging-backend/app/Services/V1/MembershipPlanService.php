<?php

namespace App\Services\V1;


use App\Models\MembershipPlan;
use App\Models\PlanBenefit;
use App\Models\MembershipPlanRecord;
use Illuminate\Support\Facades\DB;
use Exception;

class MembershipPlanService
{
    public function getAllActivePlans()
    {
        return MembershipPlan::where('status', 'active')->with('benefits')->orderBy('price', 'asc')->get();
    }

    public function getPlanForMember($memberId)
    {
        return MembershipPlanRecord::where('member_id', $memberId)
            ->where('end_date', '>', now())
            ->orderBy('end_date', 'desc')
            ->first();
    }

    public function subscribeToPlan($memberId, $planId, $paymentMethod, $cardId = null)
    {
        $plan = MembershipPlan::findOrFail($planId);

        return DB::transaction(function () use ($memberId, $plan, $paymentMethod, $cardId) {
            $paymentService = app(PaymentService::class);
            $paymentResult = $paymentService->processSubscriptionPayment(
                memberId: $memberId,
                amount: $plan->price,
                method: $paymentMethod,
                cardId: $cardId,
                description: "Membership Subscription: {$plan->name}",
                relatedObject: $plan
            );

            // Safety Check
            if (!isset($paymentResult['status']) || $paymentResult['status'] !== 'paid') {
                throw new \Exception("Payment processing failed.");
            }

            // 2. Terminate Existing Active Plan
            $activePlan = MembershipPlanRecord::where('member_id', $memberId)
                ->where('end_date', '>', now())
                ->orderBy('end_date', 'desc')
                ->first();

            if ($activePlan) {
                $activePlan->update(['end_date' => now()]);
            }

            // 3. Create Subscription Record
            $subscription = MembershipPlanRecord::create([
                'member_id'          => $memberId,
                'membership_plan_id' => $plan->id,
                'plan_name'          => $plan->name,
                'price_paid'         => $plan->price,
                'point_rate'         => $plan->point_rate,
                'extra_discount'     => $plan->extra_discount,
                'duration_in_days'   => $plan->duration_in_days,
                'start_date'         => now(),
                'end_date'           => now()->addDays($plan->duration_in_days),
            ]);

            return $subscription;
        });
    }
}
