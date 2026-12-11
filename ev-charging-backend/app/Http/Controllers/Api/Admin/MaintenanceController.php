<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\MaintenanceService;
use App\Http\Requests\Admin\Maintenance\IndexMaintenanceRequest;
use App\Http\Requests\Admin\Maintenance\StoreMaintenanceRequest;
use App\Http\Requests\Admin\Maintenance\UpdateMaintenanceRequest;
use App\Http\Requests\Admin\Maintenance\CalendarMaintenanceRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

/**
 * Class MaintenanceController
 * 
 * Handles HTTP requests for maintenance CRUD operations in the Admin Portal.
 * Delegates business logic to MaintenanceService and returns JSON responses.
 */
class MaintenanceController extends Controller
{
    /**
     * Maintenance Service for business logic
     *
     * @var MaintenanceService
     */
    protected MaintenanceService $maintenanceService;

    /**
     * Initialize MaintenanceController with MaintenanceService dependency
     *
     * @param MaintenanceService $maintenanceService
     * @return void
     */
    public function __construct(MaintenanceService $maintenanceService)
    {
        $this->maintenanceService = $maintenanceService;
    }

    /**
     * List maintenance records with filters
     * 
     * @param IndexMaintenanceRequest $request Validated request with filter parameters
     * @return JsonResponse Paginated list of maintenance records
     */
    public function index(IndexMaintenanceRequest $request): JsonResponse
    {
        try {
            // Extract filters from validated request data
            $filters = $request->only([
                'charger_id',
                'station_id',
                'status',
                'repair_type',
                'start_date',
                'end_date',
                'per_page'
            ]);
            
            // Call MaintenanceService.getMaintenanceRecords() with filters
            $maintenanceRecords = $this->maintenanceService->getMaintenanceRecords($filters);
            
            // Return JSON response with paginated maintenance records
            return response()->json([
                'success' => true,
                'data' => collect($maintenanceRecords->items())->map(function ($maintenance) {
                    return [
                        'id' => $maintenance->id,
                        'charger_id' => $maintenance->charger_id,
                        'charger' => [
                            'id' => $maintenance->charger->id,
                            'connector_type' => $maintenance->charger->connector_type,
                            'power_output' => $maintenance->charger->power_output,
                            'operational_status' => $maintenance->charger->operational_status,
                            'station' => $maintenance->charger->station ? [
                                'id' => $maintenance->charger->station->id,
                                'name' => $maintenance->charger->station->name,
                                'address' => $maintenance->charger->station->address,
                            ] : null,
                        ],
                        'performed_by' => $maintenance->performed_by,
                        'repair_type' => $maintenance->repair_type,
                        'description' => $maintenance->description,
                        'cost' => $maintenance->cost,
                        'status' => $maintenance->status,
                        'start_date' => $maintenance->start_date->format('Y-m-d'),
                        'end_date' => $maintenance->end_date->format('Y-m-d'),
                        'start_time' => $maintenance->start_time ? $maintenance->start_time->format('Y-m-d H:i:s') : null,
                        'end_time' => $maintenance->end_time ? $maintenance->end_time->format('Y-m-d H:i:s') : null,
                        'attachments_count' => $maintenance->attachments->count(),
                        'created_at' => $maintenance->created_at,
                        'updated_at' => $maintenance->updated_at,
                    ];
                })->values()->all(),
                'pagination' => [
                    'current_page' => $maintenanceRecords->currentPage(),
                    'per_page' => $maintenanceRecords->perPage(),
                    'total' => $maintenanceRecords->total(),
                    'last_page' => $maintenanceRecords->lastPage(),
                    'from' => $maintenanceRecords->firstItem(),
                    'to' => $maintenanceRecords->lastItem(),
                ]
            ]);
        } catch (\Exception $e) {
            // Handle exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while retrieving maintenance records',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show single maintenance record details
     * 
     * @param int $id Maintenance ID
     * @return JsonResponse Maintenance details
     */
    public function show(int $id): JsonResponse
    {
        try {
            // Call MaintenanceService.getMaintenanceRecord()
            $maintenance = $this->maintenanceService->getMaintenanceRecord($id);
            
            // Return JSON response with maintenance details
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $maintenance->id,
                    'charger_id' => $maintenance->charger_id,
                    'charger' => [
                        'id' => $maintenance->charger->id,
                        'connector_type' => $maintenance->charger->connector_type,
                        'power_output' => $maintenance->charger->power_output,
                        'operational_status' => $maintenance->charger->operational_status,
                        'station' => $maintenance->charger->station ? [
                            'id' => $maintenance->charger->station->id,
                            'name' => $maintenance->charger->station->name,
                            'address' => $maintenance->charger->station->address,
                        ] : null,
                    ],
                    'performed_by' => $maintenance->performed_by,
                    'repair_type' => $maintenance->repair_type,
                    'description' => $maintenance->description,
                    'cost' => $maintenance->cost,
                    'status' => $maintenance->status,
                    'start_date' => $maintenance->start_date->format('Y-m-d'),
                    'end_date' => $maintenance->end_date->format('Y-m-d'),
                    'start_time' => $maintenance->start_time ? $maintenance->start_time->format('Y-m-d H:i:s') : null,
                    'end_time' => $maintenance->end_time ? $maintenance->end_time->format('Y-m-d H:i:s') : null,
                    'attachments' => $maintenance->attachments->map(function ($attachment) {
                        return [
                            'id' => $attachment->id,
                            'file_name' => $attachment->file_name,
                            'file_type' => $attachment->file_type,
                            'file_url' => Storage::url($attachment->file_url),
                            'created_at' => $attachment->created_at,
                        ];
                    }),
                    'created_at' => $maintenance->created_at,
                    'updated_at' => $maintenance->updated_at,
                ]
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            // Handle maintenance not found with 404 response
            return response()->json([
                'success' => false,
                'message' => 'Maintenance record not found',
            ], 404);
        } catch (\Exception $e) {
            // Handle other exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while retrieving the maintenance record',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Create new maintenance record
     * 
     * @param StoreMaintenanceRequest $request Validated request with maintenance data
     * @return JsonResponse Created maintenance with 201 status
     */
    public function store(StoreMaintenanceRequest $request): JsonResponse
    {
        try {
            // Extract validated data
            $validatedData = $request->validated();
            
            // Call MaintenanceService.createMaintenance()
            $maintenance = $this->maintenanceService->createMaintenance($validatedData);
            
            // Return JSON response with created maintenance and 201 status
            return response()->json([
                'success' => true,
                'message' => 'Maintenance record created successfully',
                'data' => [
                    'id' => $maintenance->id,
                    'charger_id' => $maintenance->charger_id,
                    'charger' => [
                        'id' => $maintenance->charger->id,
                        'connector_type' => $maintenance->charger->connector_type,
                        'power_output' => $maintenance->charger->power_output,
                        'operational_status' => $maintenance->charger->operational_status,
                        'station' => $maintenance->charger->station ? [
                            'id' => $maintenance->charger->station->id,
                            'name' => $maintenance->charger->station->name,
                            'address' => $maintenance->charger->station->address,
                        ] : null,
                    ],
                    'performed_by' => $maintenance->performed_by,
                    'repair_type' => $maintenance->repair_type,
                    'description' => $maintenance->description,
                    'cost' => $maintenance->cost,
                    'status' => $maintenance->status,
                    'start_date' => $maintenance->start_date->format('Y-m-d'),
                    'end_date' => $maintenance->end_date->format('Y-m-d'),
                    'start_time' => $maintenance->start_time ? $maintenance->start_time->format('Y-m-d H:i:s') : null,
                    'end_time' => $maintenance->end_time ? $maintenance->end_time->format('Y-m-d H:i:s') : null,
                    'attachments' => $maintenance->attachments->map(function ($attachment) {
                        return [
                            'id' => $attachment->id,
                            'file_name' => $attachment->file_name,
                            'file_type' => $attachment->file_type,
                            'file_url' => Storage::url($attachment->file_url),
                            'created_at' => $attachment->created_at,
                        ];
                    }),
                    'created_at' => $maintenance->created_at,
                    'updated_at' => $maintenance->updated_at,
                ]
            ], 201);
        } catch (\Exception $e) {
            // Handle scheduling conflicts and other exceptions
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Update existing maintenance record
     * 
     * @param UpdateMaintenanceRequest $request Validated request with updated data
     * @param int $id Maintenance ID
     * @return JsonResponse Updated maintenance
     */
    public function update(UpdateMaintenanceRequest $request, int $id): JsonResponse
    {
        try {
            // Extract validated data
            $validatedData = $request->validated();
            
            // Call MaintenanceService.updateMaintenance()
            $maintenance = $this->maintenanceService->updateMaintenance($id, $validatedData);
            
            // Return JSON response with updated maintenance
            return response()->json([
                'success' => true,
                'message' => 'Maintenance record updated successfully',
                'data' => [
                    'id' => $maintenance->id,
                    'charger_id' => $maintenance->charger_id,
                    'charger' => [
                        'id' => $maintenance->charger->id,
                        'connector_type' => $maintenance->charger->connector_type,
                        'power_output' => $maintenance->charger->power_output,
                        'operational_status' => $maintenance->charger->operational_status,
                        'station' => $maintenance->charger->station ? [
                            'id' => $maintenance->charger->station->id,
                            'name' => $maintenance->charger->station->name,
                            'address' => $maintenance->charger->station->address,
                        ] : null,
                    ],
                    'performed_by' => $maintenance->performed_by,
                    'repair_type' => $maintenance->repair_type,
                    'description' => $maintenance->description,
                    'cost' => $maintenance->cost,
                    'status' => $maintenance->status,
                    'start_date' => $maintenance->start_date->format('Y-m-d'),
                    'end_date' => $maintenance->end_date->format('Y-m-d'),
                    'start_time' => $maintenance->start_time ? $maintenance->start_time->format('Y-m-d H:i:s') : null,
                    'end_time' => $maintenance->end_time ? $maintenance->end_time->format('Y-m-d H:i:s') : null,
                    'attachments' => $maintenance->attachments->map(function ($attachment) {
                        return [
                            'id' => $attachment->id,
                            'file_name' => $attachment->file_name,
                            'file_type' => $attachment->file_type,
                            'file_url' => Storage::url($attachment->file_url),
                            'created_at' => $attachment->created_at,
                        ];
                    }),
                    'created_at' => $maintenance->created_at,
                    'updated_at' => $maintenance->updated_at,
                ]
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            // Handle maintenance not found with 404 response
            return response()->json([
                'success' => false,
                'message' => 'Maintenance record not found',
            ], 404);
        } catch (\Exception $e) {
            // Handle scheduling conflicts and other exceptions
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Delete maintenance record
     * 
     * @param int $id Maintenance ID
     * @return JsonResponse Success message
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            // Call MaintenanceService.deleteMaintenance()
            $this->maintenanceService->deleteMaintenance($id);
            
            // Return JSON response with success message
            return response()->json([
                'success' => true,
                'message' => 'Maintenance record deleted successfully',
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            // Handle maintenance not found with 404 response
            return response()->json([
                'success' => false,
                'message' => 'Maintenance record not found',
            ], 404);
        } catch (\Exception $e) {
            // Handle other exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while deleting the maintenance record',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get maintenance calendar view
     * 
     * @param CalendarMaintenanceRequest $request Validated request with calendar filters
     * @return JsonResponse Maintenance records formatted for calendar
     */
    public function calendar(CalendarMaintenanceRequest $request): JsonResponse
    {
        try {
            // Extract filters from validated request data
            $filters = $request->only([
                'start_date',
                'end_date',
                'station_id',
                'charger_id',
                'status'
            ]);
            
            \Log::info('Calendar Request', ['filters' => $filters]);
            
            // Call MaintenanceService.getMaintenanceCalendar() with filters
            $maintenanceRecords = $this->maintenanceService->getMaintenanceCalendar($filters);
            
            \Log::info('Calendar Results', ['count' => $maintenanceRecords->count()]);
            
            $mappedData = $maintenanceRecords->map(function ($maintenance) {
                $charger = $maintenance->charger;
                $chargerType = $charger ? $charger->connector_type : 'Unknown';
                
                return [
                    'id' => $maintenance->id,
                    'title' => "{$maintenance->repair_type} - {$chargerType}",
                    'charger_id' => $maintenance->charger_id,
                    'charger' => $charger ? [
                        'id' => $charger->id,
                        'connector_type' => $charger->connector_type,
                        'charge_point_id' => $charger->charge_point_id,
                        'station' => $charger->station ? [
                            'id' => $charger->station->id,
                            'name' => $charger->station->name,
                        ] : null,
                    ] : null,
                    'start' => $maintenance->start_date->format('Y-m-d'),
                    'end' => $maintenance->end_date->format('Y-m-d'),
                    'status' => $maintenance->status,
                    'description' => $maintenance->description,
                    'performed_by' => $maintenance->performed_by,
                    'cost' => $maintenance->cost,
                ];
            });
            
            \Log::info('Mapped Data', ['data' => $mappedData->toArray()]);
            
            // Return JSON response with calendar data
            return response()->json([
                'success' => true,
                'data' => $mappedData,
            ]);
        } catch (\Exception $e) {
            // Handle exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while retrieving calendar data',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
