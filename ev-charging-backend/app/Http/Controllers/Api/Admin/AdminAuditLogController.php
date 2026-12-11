<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AuditLog\IndexAuditLogRequest;
use App\Models\AdminAuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Class AdminAuditLogController
 * 
 * Handles HTTP requests for audit log querying in the Admin Portal.
 * Only accessible by root and super_admin roles.
 */
class AdminAuditLogController extends Controller
{
    /**
     * List audit logs with filtering and pagination
     * 
     * @param IndexAuditLogRequest $request Validated request with filter parameters
     * @return JsonResponse Paginated list of audit logs
     */
    public function index(IndexAuditLogRequest $request): JsonResponse
    {
        try {
            // Start with base query
            $query = AdminAuditLog::query();
            
            // Apply filters based on request parameters
            if ($request->filled('admin_id')) {
                $query->byAdmin($request->input('admin_id'));
            }
            
            if ($request->filled('action')) {
                $query->byAction($request->input('action'));
            }
            
            if ($request->filled('entity_type')) {
                $query->byEntity($request->input('entity_type'));
            }
            
            if ($request->filled('status_code')) {
                $query->byStatusCode($request->input('status_code'));
            }
            
            if ($request->filled('date_from') && $request->filled('date_to')) {
                $query->byDateRange(
                    $request->input('date_from'),
                    $request->input('date_to')
                );
            }
            
            if ($request->filled('http_method')) {
                $query->where('http_method', $request->input('http_method'));
            }
            
            if ($request->filled('endpoint_path')) {
                $query->where('endpoint_path', 'like', '%' . $request->input('endpoint_path') . '%');
            }
            
            // Handle search parameter (alias for endpoint_path)
            if ($request->filled('search')) {
                $query->where('endpoint_path', 'like', '%' . $request->input('search') . '%');
            }
            
            // Apply sorting
            $sortBy = $request->input('sort_by', 'created_at');
            $sortOrder = $request->input('sort_order', 'desc');
            
            // Validate sort_by to prevent SQL injection
            $allowedSortFields = ['created_at', 'action', 'entity_type', 'http_method', 'status_code'];
            if (in_array($sortBy, $allowedSortFields)) {
                $query->orderBy($sortBy, $sortOrder);
            } else {
                // Default sorting
                $query->orderBy('created_at', 'desc');
            }
            
            // Load admin relationship
            $query->with('admin:id,full_name,email,role');
            
            // Paginate results
            $perPage = $request->input('per_page', 15);
            $page = $request->input('page', 1);
            
            // Laravel's paginate() automatically uses the 'page' query parameter
            // but we can explicitly set it if needed
            $auditLogs = $query->paginate($perPage, ['*'], 'page', $page);
            
            // Return JSON response with paginated audit logs
            return response()->json([
                'success' => true,
                'data' => $auditLogs->items(),
                'pagination' => [
                    'current_page' => $auditLogs->currentPage(),
                    'per_page' => $auditLogs->perPage(),
                    'total' => $auditLogs->total(),
                    'last_page' => $auditLogs->lastPage(),
                    'from' => $auditLogs->firstItem(),
                    'to' => $auditLogs->lastItem(),
                ]
            ]);
        } catch (\Exception $e) {
            // Handle exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while retrieving audit logs',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    
    /**
     * Show single audit log details
     * 
     * @param int $id Audit log ID
     * @return JsonResponse Audit log details
     */
    public function show(int $id): JsonResponse
    {
        try {
            // Check authorization
            if (!Gate::allows('is-root-or-super-admin')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. Only root and super_admin can view audit logs.',
                ], 403);
            }
            
            // Find audit log with admin relationship
            $auditLog = AdminAuditLog::with('admin:id,full_name,email,role')->findOrFail($id);
            
            // Return JSON response with audit log details
            return response()->json([
                'success' => true,
                'data' => $auditLog
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            // Handle audit log not found with 404 response
            return response()->json([
                'success' => false,
                'message' => 'Audit log not found',
            ], 404);
        } catch (\Exception $e) {
            // Handle other exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while retrieving the audit log',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
