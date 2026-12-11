<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Station;
use App\Services\Admin\StationService;
use App\Http\Requests\Admin\Station\IndexStationRequest;
use App\Http\Requests\Admin\Station\StoreStationRequest;
use App\Http\Requests\Admin\Station\UpdateStationRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

/**
 * Class StationController
 * 
 * Handles HTTP requests for station CRUD operations in the Admin Portal.
 * Delegates business logic to StationService and returns JSON responses.
 */
class StationController extends Controller
{
    /**
     * Station Service for business logic
     *
     * @var StationService
     */
    protected StationService $stationService;

    /**
     * Initialize StationController with StationService dependency
     *
     * @param StationService $stationService
     * @return void
     */
    public function __construct(StationService $stationService)
    {
        $this->stationService = $stationService;
    }

    /**
     * List stations with search, filter, and sort capabilities
     * 
     * @param IndexStationRequest $request Validated request with filter parameters
     * @return JsonResponse Paginated list of stations
     */
    public function index(IndexStationRequest $request): JsonResponse
    {
        try {
            // Check authorization
            $this->authorize('viewAny', Station::class);

            // Extract filters from validated request data
            $filters = $request->only([
                'search',
                'status',
                'location',
                'operator',
                'connector_type',
                'sort_by',
                'sort_order',
                'per_page'
            ]);
            
            // Call StationService.getStations() with filters and authenticated admin
            $stations = $this->stationService->getStations($filters, $request->user());
            
            // Return JSON response with paginated stations
            return response()->json([
                'success' => true,
                'data' => collect($stations->items())->map(function ($station) {
                    return [
                        'id' => $station->id,
                        'name' => $station->name,
                        'operator' => $station->operator,
                        'address' => $station->address,
                        'picture' => $station->picture ? Storage::url($station->picture) : null,
                        'latitude' => $station->latitude,
                        'longitude' => $station->longitude,
                        'opening_hours' => $station->opening_hours,
                        'operational_status' => $station->operational_status,
                        'sessions_today' => $station->sessions_today,
                        'chargers_count' => $station->chargers->count(),
                        'created_at' => $station->created_at,
                        'updated_at' => $station->updated_at,
                    ];
                })->values()->all(),
                'pagination' => [
                    'current_page' => $stations->currentPage(),
                    'per_page' => $stations->perPage(),
                    'total' => $stations->total(),
                    'last_page' => $stations->lastPage(),
                    'from' => $stations->firstItem(),
                    'to' => $stations->lastItem(),
                ]
            ]);
        } catch (\Exception $e) {
            // Handle exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while retrieving stations',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show single station details with chargers
     * 
     * @param int $id Station ID
     * @return JsonResponse Station details
     */
    public function show(int $id): JsonResponse
    {
        try {
            // Call StationService.getStation()
            $station = $this->stationService->getStation($id);
            
            // Check authorization
            $this->authorize('view', $station);
            
            // Return JSON response with station details including chargers
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $station->id,
                    'name' => $station->name,
                    'operator' => $station->operator,
                    'address' => $station->address,
                    'picture' => $station->picture ? Storage::url($station->picture) : null,
                    'latitude' => $station->latitude,
                    'longitude' => $station->longitude,
                    'opening_hours' => $station->opening_hours,
                    'operational_status' => $station->operational_status,
                    'sessions_today' => $station->sessions_today,
                    'created_at' => $station->created_at,
                    'updated_at' => $station->updated_at,
                    'chargers' => $station->chargers->map(function ($charger) {
                        return [
                            'id' => $charger->id,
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
                    }),
                ]
            ]);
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
                'message' => 'An error occurred while retrieving the station',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Create new station WITHOUT chargers
     * 
     * Note: Chargers are created automatically by the OCPP server when VCP connects.
     * Admins can later attach existing chargers to this station.
     * 
     * @param StoreStationRequest $request Validated request with station data
     * @return JsonResponse Created station with 201 status
     */
    public function store(StoreStationRequest $request): JsonResponse
    {
        try {
            // Check authorization
            $this->authorize('create', Station::class);

            // Extract validated data
            $validatedData = $request->validated();
            
            // Set admin_id based on authenticated user
            // For white label admins, set their own ID
            // For super admins and root, admin_id can be null or specified
            $admin = $request->user();
            if ($admin->role === 'wl_admin') {
                $validatedData['admin_id'] = $admin->id;
            } elseif (!isset($validatedData['admin_id'])) {
                // Super admin/root can optionally specify admin_id, otherwise null
                $validatedData['admin_id'] = null;
            }
            
            // Call StationService.createStation() - creates station WITHOUT chargers
            $station = $this->stationService->createStation($validatedData);
            
            // Return JSON response with created station and 201 status
            // Chargers array will be empty for newly created stations
            return response()->json([
                'success' => true,
                'message' => 'Station created successfully. You can now attach chargers to this station.',
                'data' => [
                    'id' => $station->id,
                    'name' => $station->name,
                    'operator' => $station->operator,
                    'address' => $station->address,
                    'picture' => $station->picture ? Storage::url($station->picture) : null,
                    'latitude' => $station->latitude,
                    'longitude' => $station->longitude,
                    'opening_hours' => $station->opening_hours,
                    'operational_status' => $station->operational_status,
                    'sessions_today' => $station->sessions_today,
                    'created_at' => $station->created_at,
                    'updated_at' => $station->updated_at,
                    'chargers' => [], // Empty - chargers are attached separately
                ]
            ], 201);
        } catch (\App\Exceptions\GeocodingException $e) {
            // Handle geocoding errors with 422 response
            return response()->json([
                'success' => false,
                'message' => 'Failed to geocode the provided address',
                'error' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            // Handle other exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while creating the station',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update existing station
     * 
     * @param UpdateStationRequest $request Validated request with updated data
     * @param int $id Station ID
     * @return JsonResponse Updated station
     */
    public function update(UpdateStationRequest $request, int $id): JsonResponse
    {
        try {
            // Get the station first to check authorization
            $station = $this->stationService->getStation($id);
            
            // Check authorization
            $this->authorize('update', $station);

            // Extract validated data
            $validatedData = $request->validated();
            
            // Call StationService.updateStation()
            $station = $this->stationService->updateStation($id, $validatedData);
            
            // Return JSON response with updated station
            return response()->json([
                'success' => true,
                'message' => 'Station updated successfully',
                'data' => [
                    'id' => $station->id,
                    'name' => $station->name,
                    'operator' => $station->operator,
                    'address' => $station->address,
                    'picture' => $station->picture ? Storage::url($station->picture) : null,
                    'latitude' => $station->latitude,
                    'longitude' => $station->longitude,
                    'opening_hours' => $station->opening_hours,
                    'operational_status' => $station->operational_status,
                    'sessions_today' => $station->sessions_today,
                    'created_at' => $station->created_at,
                    'updated_at' => $station->updated_at,
                    'chargers' => $station->chargers->map(function ($charger) {
                        return [
                            'id' => $charger->id,
                            'connector_type' => $charger->connector_type,
                            'power_output' => $charger->power_output,
                            'status' => $charger->status,
                            'operational_status' => $charger->operational_status,
                            'fee' => $charger->fee,
                            'endpoint' => $charger->endpoint,
                            'created_at' => $charger->created_at,
                            'updated_at' => $charger->updated_at,
                        ];
                    }),
                ]
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            // Handle station not found with 404 response
            return response()->json([
                'success' => false,
                'message' => 'Station not found',
            ], 404);
        } catch (\App\Exceptions\GeocodingException $e) {
            // Handle geocoding errors with 422 response
            return response()->json([
                'success' => false,
                'message' => 'Failed to geocode the provided address',
                'error' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            // Handle other exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while updating the station',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete station and detach all chargers
     * 
     * Important: This detaches chargers from the station but does NOT delete them.
     * Chargers become unattached and can be reassigned to other stations.
     * 
     * @param int $id Station ID
     * @return JsonResponse Success message
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            // Get the station first to check authorization
            $station = $this->stationService->getStation($id);
            
            // Check authorization
            $this->authorize('delete', $station);

            // Call StationService.deleteStation() - detaches chargers, doesn't delete them
            $this->stationService->deleteStation($id);
            
            // Return JSON response with success message
            return response()->json([
                'success' => true,
                'message' => 'Station deleted successfully. All chargers have been detached and are now available for reassignment.',
            ]);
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
                'message' => 'An error occurred while deleting the station',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
