<?php

namespace App\Http\Controllers\Api\Admin\Vehicle;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Vehicle\StoreVehicleBrandRequest;
use App\Http\Requests\Admin\Vehicle\UpdateVehicleBrandRequest;
use App\Http\Resources\Admin\VehicleBrandResource;
use App\Models\VehicleBrand;
use App\Services\Admin\VehicleBrandService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VehicleBrandController extends Controller
{
    public function __construct(protected VehicleBrandService $vehicleBrandService) {}

    /**
     * Display a listing of vehicle brands.
     * GET /api/admin/vehicle-brands
     */
    public function index(Request $request)
    {
        $brands = $this->vehicleBrandService->listBrands($request);

        return response()->json([
            'message' => 'Vehicle brands retrieved successfully',
            'data' => [
                'data' => VehicleBrandResource::collection($brands->items()),
                'current_page' => $brands->currentPage(),
                'last_page' => $brands->lastPage(),
                'per_page' => $brands->perPage(),
                'total' => $brands->total(),
                'from' => $brands->firstItem(),
                'to' => $brands->lastItem(),
            ]
        ]);
    }

    /**
     * Store a newly created vehicle brand.
     * POST /api/admin/vehicle-brands
     */
    public function store(StoreVehicleBrandRequest $request)
    {
        $validated = $request->validated();
        $logoFile = $request->file('logo');

        $brand = $this->vehicleBrandService->createBrand($validated, $logoFile);

        return (new VehicleBrandResource($brand))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified vehicle brand.
     * GET /api/admin/vehicle-brands/{vehicleBrand}
     */
    public function show(VehicleBrand $vehicleBrand)
    {
        $vehicleBrand->loadCount('models');

        return new VehicleBrandResource($vehicleBrand);
    }

    /**
     * Update the specified vehicle brand.
     * PUT/PATCH /api/admin/vehicle-brands/{vehicleBrand}
     */
    public function update(UpdateVehicleBrandRequest $request, VehicleBrand $vehicleBrand)
    {
        try {
            $validated = $request->validated();
            $logoFile = $request->file('logo');

            // Debug: Log what we received
            \Log::info('VehicleBrand update request received', [
                'brand_id' => $vehicleBrand->id,
                'request_data' => $request->all(),
                'validated_data' => $validated,
                'has_logo_file' => $request->hasFile('logo')
            ]);

            // Ensure name is always present - get directly from request if validation removed it
            if (empty($validated) || !isset($validated['name'])) {
                if ($request->has('name')) {
                    $validated['name'] = $request->input('name');
                } else {
                    \Log::warning('No name field in update request', [
                        'brand_id' => $vehicleBrand->id,
                        'request_all' => $request->all()
                    ]);
                }
            }

            $updatedBrand = $this->vehicleBrandService->updateBrand($vehicleBrand, $validated, $logoFile);

            return new VehicleBrandResource($updatedBrand);
        } catch (\Exception $e) {
            \Log::error('Error updating vehicle brand', [
                'brand_id' => $vehicleBrand->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Remove the specified vehicle brand.
     * DELETE /api/admin/vehicle-brands/{vehicleBrand}
     */
    public function destroy(VehicleBrand $vehicleBrand)
    {
        $this->vehicleBrandService->deleteBrand($vehicleBrand);

        return response()->noContent();
    }

    /**
     * Bulk delete vehicle brands.
     * DELETE /api/admin/vehicle-brands
     */
    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:vehicle_brands,id'
        ]);

        $this->vehicleBrandService->bulkDeleteBrands($request->input('ids'));

        return response()->noContent();
    }
}

