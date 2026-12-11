<?php

namespace App\Http\Controllers\Api\Admin\Membership;

use App\Http\Controllers\Controller;
use App\Services\Admin\MembershipPlanService;
use App\Http\Resources\Admin\MembershipPlanResource;
use App\Models\MembershipPlan;
use App\Http\Requests\Admin\Membership\StorePlanRequest;
use App\Http\Requests\Admin\Membership\UpdatePlanRequest;
use Illuminate\Http\Request;

class MembershipPlanController extends Controller
{

    public function __construct(protected MembershipPlanService $membershipPlanService) {}

    /**
     * Display a listing of the resource.
     * GET /api/admin/membership-plans
     */
    public function index(Request $request)
    {
        $plan = $this->membershipPlanService->listPlans($request);
        return MembershipPlanResource::collection($plan);
    }

    /**
     * Store a newly created resource in storage.
     * POST /api/admin/membership-plans
     *
     * @param StorePlanRequest $request The validated request object.
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StorePlanRequest $request)
    {
        // 1. Validates the request automatically via StorePlanRequest.
        // Retrieves the validated data safe for processing.
        $validatedData = $request->validated();

        // 2. Delegates the creation logic to the service layer.
        // The service handles duration calculation and transaction management.
        $plan = $this->membershipPlanService->createPlan($validatedData);

        // 3. Returns the newly created resource with a 201 Created status.
        return (new MembershipPlanResource($plan))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     * GET /api/admin/membership-plans/{membershipPlan}
     *
     * @param MembershipPlan $membershipPlan The plan model injected via Route Model Binding.
     * @return MembershipPlanResource
     */
    public function show(MembershipPlan $membershipPlan)
    {
        // Eager loads the 'benefits' relationship to ensure they are included in the response.
        // This triggers the 'whenLoaded' check in the Resource class.
        $membershipPlan->load('benefits');

        return new MembershipPlanResource($membershipPlan);
    }

    /**
     * Update the specified resource in storage.
     * PUT /api/admin/membership-plans/{membershipPlan}
     *
     * @param UpdatePlanRequest $request The validated update request.
     * @param MembershipPlan $membershipPlan The plan model to update.
     * @return MembershipPlanResource
     */
    public function update(UpdatePlanRequest $request, MembershipPlan $membershipPlan)
    {
        // Retrieves validated data.
        $validatedData = $request->validated();

        // Delegates the update logic to the service layer.
        // The service handles duration recalculation and benefit synchronization.
        $updatedPlan = $this->membershipPlanService->updatePlan($membershipPlan, $validatedData);

        // Returns the updated resource.
        return new MembershipPlanResource($updatedPlan);
    }

    /**
     * Remove the specified resource from storage.
     * DELETE /api/admin/membership-plans/{membershipPlan}
     */
    public function destroy(MembershipPlan $membershipPlan)
    {
        // Prevent deleting already soft-deleted items via route binding loophole
        if ($membershipPlan->trashed()) {
            abort(404);
        }

        $this->membershipPlanService->deletePlan($membershipPlan);
        return response()->noContent();
    }

    /**
     * Handle bulk deletion of inactive plans.
     * DELETE /api/admin/membership-plans
     */
    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids'   => 'required|array',
            'ids.*' => [
                'integer',
                // Ensure exists and is not deleted
                \Illuminate\Validation\Rule::exists('membership_plans', 'id')->whereNull('deleted_at')
            ],
        ]);

        $this->membershipPlanService->bulkDeletePlans($validated['ids']);
        return response()->noContent();
    }

    /**
     * Retrieve a list of active plans for dropdown selection.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function all()
    {
        $plans = MembershipPlan::where('status', 'active')
            ->select('id', 'name', 'duration_value', 'duration_unit', 'duration_in_days')
            ->get();

        return response()->json($plans);
    }
}
