<?php

namespace App\Http\Controllers\Api\Admin\Vehicle;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\VehicleResource;
use App\Models\Vehicle;
use App\Services\Admin\VehicleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function __construct(protected VehicleService $vehicleService) {}

    /**
     * Display a listing of all vehicles registered by members.
     * GET /api/admin/vehicles
     */
    public function index(Request $request)
    {
        $vehicles = $this->vehicleService->listVehicles($request);

        return response()->json([
            'message' => 'Vehicles retrieved successfully',
            'data' => [
                'data' => VehicleResource::collection($vehicles->items()),
                'current_page' => $vehicles->currentPage(),
                'last_page' => $vehicles->lastPage(),
                'per_page' => $vehicles->perPage(),
                'total' => $vehicles->total(),
                'from' => $vehicles->firstItem(),
                'to' => $vehicles->lastItem(),
            ]
        ]);
    }

    /**
     * Display the specified vehicle.
     * GET /api/admin/vehicles/{vehicle}
     */
    public function show(Vehicle $vehicle)
    {
        $vehicle->load(['member', 'model.brand']);

        return new VehicleResource($vehicle);
    }
}

