<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ChargerService;
use App\Http\Requests\Admin\Charger\StoreChargerRequest;
use App\Http\Requests\Admin\Charger\UpdateChargerRequest;
use Illuminate\Http\JsonResponse;

/**
 * Class ChargerController
 * 
 * Handles HTTP requests for charger CRUD operations in the Admin Portal.
 * Delegates business logic to ChargerService and returns JSON responses.
 */
class ChargerController extends Controller
{
    /**
     * Charger Service for business logic
     *
     * @var ChargerService
     */
    protected ChargerService $chargerService;

    /**
     * Initialize ChargerController with ChargerService dependency
     *
     * @param ChargerService $chargerService
     * @return void
     */
    public function __construct(ChargerService $chargerService)
    {
        $this->chargerService = $chargerService;
    }

    /**
     * List chargers with optional filtering
     * 
     * @param \Illuminate\Http\Request $request
     * @return JsonResponse List of chargers
     */
    public function index(\Illuminate\Http\Request $request): JsonResponse
    {
        try {
            $query = \App\Models\Charger::with('station');

            // Filter for unattached chargers (station_id = null)
            if ($request->has('unattached') && $request->boolean('unattached')) {
                $query->whereNull('station_id');
            }

            // Filter by station_id if provided
            if ($request->has('station_id')) {
                $query->where('station_id', $request->input('station_id'));
            }

            $chargers = $query->get();

            return response()->json([
                'success' => true,
                'data' => $chargers->map(function ($charger) {
                    return [
                        'id' => $charger->id,
                        'station_id' => $charger->station_id,
                        'station_name' => $charger->station ? $charger->station->name : null,
                        'connector_type' => $charger->connector_type,
                        'power_output' => $charger->power_output,
                        'status' => $charger->status,
                        'operational_status' => $charger->operational_status,
                        'fee' => $charger->fee,
                        'endpoint' => $charger->endpoint,
                        'charge_point_id' => $charger->charge_point_id,
                        'model' => $charger->model,
                        'vendor' => $charger->vendor,
                        'firmware_version' => $charger->firmware_version,
                        'created_at' => $charger->created_at,
                        'updated_at' => $charger->updated_at,
                    ];
                })->values()->all()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while retrieving chargers',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Create new charger
     * 
     * NOTE: This endpoint is disabled. Authorization will fail in StoreChargerRequest
     * before this method executes. Laravel's exception handler will return a 403 response.
     * Chargers are automatically created when physical devices connect via OCPP protocol.
     * 
     * @param StoreChargerRequest $request Validated request with charger data
     * @return JsonResponse Created charger with 201 status
     */
    public function store(StoreChargerRequest $request): JsonResponse
    {
        try {
            // Note: This code will not execute due to authorization failure in StoreChargerRequest
            // Extract validated data
            $validatedData = $request->validated();
            
            // Call ChargerService.createCharger()
            $charger = $this->chargerService->createCharger($validatedData);
            
            // Load station relationship if attached
            $charger->load('station');
            
            // Return JSON response with created charger and 201 status
            return response()->json([
                'success' => true,
                'message' => 'Charger created successfully',
                'data' => [
                    'id' => $charger->id,
                    'station_id' => $charger->station_id,
                    'station_name' => $charger->station ? $charger->station->name : null,
                    'connector_type' => $charger->connector_type,
                    'power_output' => $charger->power_output,
                    'status' => $charger->status,
                    'operational_status' => $charger->operational_status,
                    'fee' => $charger->fee,
                    'endpoint' => $charger->endpoint,
                    'charge_point_id' => $charger->charge_point_id,
                    'model' => $charger->model,
                    'vendor' => $charger->vendor,
                    'firmware_version' => $charger->firmware_version,
                    'created_at' => $charger->created_at,
                    'updated_at' => $charger->updated_at,
                ]
            ], 201);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            // Handle station not found with 404 response
            return response()->json([
                'success' => false,
                'message' => 'Station not found',
            ], 404);
        } catch (\Exception $e) {
            // Handle other exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while creating the charger',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update existing charger
     * 
     * NOTE: Only the 'fee' field can be modified through the frontend admin panel.
     * Other charger properties are managed by the system (OCPP protocol, maintenance services, etc.).
     * UpdateChargerRequest validates and restricts input to only the 'fee' field.
     * 
     * @param UpdateChargerRequest $request Validated request with updated data
     * @param int $id Charger ID
     * @return JsonResponse Updated charger
     */
    public function update(UpdateChargerRequest $request, int $id): JsonResponse
    {
        try {
            // Extract validated data (only 'fee' field is validated and accepted)
            $validatedData = $request->validated();
            
            // Call ChargerService.updateCharger()
            $charger = $this->chargerService->updateCharger($id, $validatedData);
            
            // Load station relationship if attached
            $charger->load('station');
            
            // Return JSON response with updated charger
            // Include informational message about fee-only restriction
            return response()->json([
                'success' => true,
                'message' => 'Charger fee updated successfully. Note: Only the fee field can be modified through the admin panel. Other charger properties are managed by the system.',
                'data' => [
                    'id' => $charger->id,
                    'station_id' => $charger->station_id,
                    'station_name' => $charger->station ? $charger->station->name : null,
                    'connector_type' => $charger->connector_type,
                    'power_output' => $charger->power_output,
                    'status' => $charger->status,
                    'operational_status' => $charger->operational_status,
                    'fee' => $charger->fee,
                    'endpoint' => $charger->endpoint,
                    'charge_point_id' => $charger->charge_point_id,
                    'model' => $charger->model,
                    'vendor' => $charger->vendor,
                    'firmware_version' => $charger->firmware_version,
                    'created_at' => $charger->created_at,
                    'updated_at' => $charger->updated_at,
                ]
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            // Handle charger or station not found with 404 response
            return response()->json([
                'success' => false,
                'message' => 'Charger or station not found',
            ], 404);
        } catch (\Exception $e) {
            // Handle other exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while updating the charger',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete charger
     * 
     * @param int $id Charger ID
     * @return JsonResponse Success message
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            // Call ChargerService.deleteCharger()
            $this->chargerService->deleteCharger($id);
            
            // Return JSON response with success message
            return response()->json([
                'success' => true,
                'message' => 'Charger deleted successfully',
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            // Handle charger not found with 404 response
            return response()->json([
                'success' => false,
                'message' => 'Charger not found',
            ], 404);
        } catch (\Exception $e) {
            // Handle other exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while deleting the charger',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
