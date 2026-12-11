<?php

namespace App\Http\Controllers\Api\Admin\Vehicle;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Vehicle\StoreVehicleModelRequest;
use App\Http\Requests\Admin\Vehicle\UpdateVehicleModelRequest;
use App\Http\Resources\Admin\VehicleModelResource;
use App\Models\VehicleModel;
use App\Services\Admin\VehicleModelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VehicleModelController extends Controller
{
    public function __construct(protected VehicleModelService $vehicleModelService) {}

    /**
     * Display a listing of vehicle models.
     * GET /api/admin/vehicle-models
     */
    public function index(Request $request)
    {
        $models = $this->vehicleModelService->listModels($request);

        return response()->json([
            'message' => 'Vehicle models retrieved successfully',
            'data' => [
                'data' => VehicleModelResource::collection($models->items()),
                'current_page' => $models->currentPage(),
                'last_page' => $models->lastPage(),
                'per_page' => $models->perPage(),
                'total' => $models->total(),
                'from' => $models->firstItem(),
                'to' => $models->lastItem(),
            ]
        ]);
    }

    /**
     * Store a newly created vehicle model.
     * POST /api/admin/vehicle-models
     */
    public function store(StoreVehicleModelRequest $request)
    {
        $validated = $request->validated();
        $imageFile = $request->file('image');

        $model = $this->vehicleModelService->createModel($validated, $imageFile);

        return (new VehicleModelResource($model->load('brand')))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified vehicle model.
     * GET /api/admin/vehicle-models/{vehicleModel}
     */
    public function show(VehicleModel $vehicleModel)
    {
        $vehicleModel->load('brand');

        return new VehicleModelResource($vehicleModel);
    }

    /**
     * Update the specified vehicle model.
     * PUT/PATCH /api/admin/vehicle-models/{vehicleModel}
     */
    public function update(UpdateVehicleModelRequest $request, VehicleModel $vehicleModel)
    {
        $validated = $request->validated();
        $imageFile = $request->file('image');

        $updatedModel = $this->vehicleModelService->updateModel($vehicleModel, $validated, $imageFile);

        return new VehicleModelResource($updatedModel);
    }

    /**
     * Remove the specified vehicle model.
     * DELETE /api/admin/vehicle-models/{vehicleModel}
     */
    public function destroy(VehicleModel $vehicleModel)
    {
        $this->vehicleModelService->deleteModel($vehicleModel);

        return response()->noContent();
    }

    /**
     * Bulk delete vehicle models.
     * DELETE /api/admin/vehicle-models
     */
    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:vehicle_models,id'
        ]);

        $this->vehicleModelService->bulkDeleteModels($request->input('ids'));

        return response()->noContent();
    }
}

