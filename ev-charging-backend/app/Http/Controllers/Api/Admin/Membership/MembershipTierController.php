<?php

namespace App\Http\Controllers\Api\Admin\Membership;

use App\Services\Admin\MembershipTierService;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\MembershipTierResource;
use App\Models\MembershipTier;
use App\Http\Requests\Admin\Membership\StoreTierRequest;
use App\Http\Requests\Admin\Membership\UpdateTierRequest;
use App\Http\Requests\Admin\Membership\BulkDestroyMembershipTierRequest;
use App\Http\Requests\Admin\Membership\AdjustTierRangesRequest;
use Illuminate\Http\Request;



class MembershipTierController extends Controller
{
    public function __construct(protected MembershipTierService $membershipTierService) {}

    /**
     * Display a listing of the resource.
     * GET /api/admin/membership-tiers
     */
    public function index(Request $request)
    {
        // 1. Call the service to get the paginated data
        $tiers = $this->membershipTierService->listTiers($request);

        // 2. Transform the data using the Resource
        // use ::collection() because $tiers is a list (paginator), not a single item
        return MembershipTierResource::collection($tiers);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTierRequest $request)
    {
        // 1. validated data
        $validatedData = $request->validated();

        // 2. Pass the clean data to the service layer to handle the creation logic.
        $tier = $this->membershipTierService->createTier($validatedData);

        // 3. Return the newly created tier, 
        //    with a 201 Created HTTP status code.
        return (new MembershipTierResource($tier))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     * GET /api/admin/membership-tiers/{membershipTier}
     */
    public function show(MembershipTier $membershipTier)
    {
        // 1. Load its benefits relationship before sending it to the resource.
        $membershipTier->load('benefits');

        // 2. Return the tier
        return new MembershipTierResource($membershipTier);
    }

    /**
     * Update the specified resource in storage.
     * PUT /api/admin/membership-tiers/{membershipTier}
     */
    public function update(UpdateTierRequest $request, MembershipTier $membershipTier)
    {
        // 1.validate data
        $validatedData = $request->validated();

        // 2. Pass the tier model and the validated data to the service for updating.
        $updatedTier = $this->membershipTierService->updateTier($membershipTier, $validatedData);

        // 3. Return the updated tier
        return new MembershipTierResource($updatedTier);
    }

    /**
     * Remove the specified resource from storage.
     * This action is protected by the new safety rule in the service layer.
     * DELETE /api/admin/membership-tiers/{membershipTier}
     */
    public function destroy(MembershipTier $membershipTier)
    {
        // Return 404 for already deleted items.
        if ($membershipTier->trashed()) {
            abort(404, 'The requested membership tier could not be found.');
        }

        // Call the service to handle the deletion.
        // The service now contains the logic to prevent deleting active tiers.
        $this->membershipTierService->deleteTier($membershipTier);

        // On success, return a 204 No Content response.
        return response()->noContent();
    }

    /**
     * Handle bulk deletion of inactive tiers.
     * DELETE /api/admin/membership-tiers
     * Body: { "ids": [1, 2, 3] }
     */
    public function bulkDestroy(BulkDestroyMembershipTierRequest $request)
    {
        // 1. Validate the incoming request format.
        $validated = $request->validated();

        // 2. Call the service to handle the bulk deletion.
        //    The service contains the logic to prevent deleting any active tiers in the batch.
        $this->membershipTierService->bulkDeleteTiers($validated['ids']);

        // 3. On success, return a 204 No Content response.
        return response()->noContent();
    }

    /**
     * Updates the entire point range structure for all tiers.
     * PUT /api/admin/membership-tiers/adjust-ranges
     *
     * @param AdjustTierRangesRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function adjustRanges(AdjustTierRangesRequest $request)
    {
        // 1. Validation is automatically handled by AdjustTierRangesRequest.
        //    It checks the basic structure and data types of the incoming 'tiers' array.
        $validatedData = $request->validated();

        // 2. Pass the validated array to the service layer.
        //    The service will perform the complex business logic validation (checking for gaps),
        //    update the tiers, and recalculate member tier records within a transaction.
        $this->membershipTierService->adjustTierRanges($validatedData['tiers']);

        // 3. On success, return a 200 OK response with a confirmation message.
        return response()->json([
            'message' => 'The membership tier structure has been successfully updated.'
        ]);
    }

    /**
     * Retrieve a list of active tiers for dropdown selection.
     * Returns only necessary fields to optimize performance.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function all()
    {

        $tiers = MembershipTier::where('status', 'active')
            ->select('id', 'name', 'start_point', 'end_point')
            ->get();

        return response()->json($tiers);
    }
}
