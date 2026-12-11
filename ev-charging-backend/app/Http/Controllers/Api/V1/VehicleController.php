<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\V1\VehicleService;
use Illuminate\Http\Request;
use App\Models\Vehicle;
use App\Models\VehicleBrand;
use App\Models\VehicleModel;
use App\Http\Requests\V1\VehicleRequest;
use Symfony\Component\HttpFoundation\JsonResponse;

class VehicleController extends Controller
{
    public function __construct(protected VehicleService $vehicleService) {}


    //Get all vehicle
    public function index()
    {
        try {
            $vehicles = $this->vehicleService->getVehiclesForMember(auth()->id());

            return response()->json([
                'message' => 'success',
                'data' => $vehicles,
            ]);
        } catch (\Exception $e) {
            logger()->error('Vehicle index error: ' . $e->getMessage());

            return response()->json(['message' => 'Failed to load vehicles'], 500);
        }
    }

    public function getBrands(): JsonResponse
    {
        $brands = $this->vehicleService->getAllBrands();
        return response()->json([
            'message' => 'success',
            'data' => $brands,
        ]);
    }

    public function getModelsByBrand($brandId): JsonResponse
    {
        $models = $this->vehicleService->getModelsByBrand($brandId);
        return response()->json([
            'message' => 'success',
            'data' => $models,
        ]);
    }

    public function store(VehicleRequest $request): JsonResponse
    {
        $data = $request->validated();
        $memberId = auth()->id();
        $vehicle = $this->vehicleService->createVehicle($memberId, $data);
        return response()->json([
            'message' => 'success',
            'data' => $vehicle,
        ]);
    }

    public function setDefault($vehicleId): JsonResponse
    {
        $memberId = auth()->id();
        try {
            $vehicle = $this->vehicleService->setDefaultVehicle($memberId, $vehicleId);
            return response()->json([
                'message' => 'success',
                'data' => $vehicle,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404, 'Vehicle not found.');
        } catch (\Exception $e) {
            logger()->error('Set default vehicle error: ' . $e->getMessage());
            return response()->json([
                'message' => 'error',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    
    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'license_plate' => 'required|string|max:20',
            'is_default' => 'sometimes|boolean'
        ]);
        $vehicle = $this->vehicleService->updateVehicle(auth()->id(), $id, $data);

        return response()->json(['message' => 'Vehicle updated', 'data' => $vehicle]);
    }

    public function delete($vehicleId): JsonResponse
    {
        $memberId = auth()->id();
        try {
            $this->vehicleService->delete($memberId, $vehicleId);
            return response()->json([
                'message' => 'success',
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404, 'Vehicle not found.');
        } catch (\Exception $e) {
            logger()->error('Delete vehicle error: ' . $e->getMessage());
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) throw $e;
            return response()->json([
                'message' => 'error',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
