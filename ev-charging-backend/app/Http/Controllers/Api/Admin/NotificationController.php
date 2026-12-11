<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\NotificationService;
use App\Http\Requests\Admin\Notification\StoreNotificationRequest;
use App\Http\Requests\Admin\Notification\UpdateNotificationRequest;
use App\Http\Requests\Admin\Notification\IndexNotificationRequest;
use App\Http\Requests\Admin\Notification\UpdateTemplateRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Class NotificationController
 * 
 * Handles HTTP requests for notification CRUD operations in the Admin Portal.
 * Delegates business logic to NotificationService and returns JSON responses.
 */
class NotificationController extends Controller
{
    /**
     * Notification Service for business logic
     *
     * @var NotificationService
     */
    protected NotificationService $notificationService;

    /**
     * Initialize NotificationController with NotificationService dependency
     *
     * @param NotificationService $notificationService
     * @return void
     */
    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * List notifications with search, filter, and sort capabilities
     * 
     * @param IndexNotificationRequest $request Validated request with filter parameters
     * @return JsonResponse Paginated list of notifications
     */
    public function index(IndexNotificationRequest $request): JsonResponse
    {
        // Extract filters from validated request data
        $filters = $request->only([
            'search',
            'status',
            'type',
            'priority',
            'role',
            'date_from',
            'date_to',
            'sort_by',
            'sort_order',
            'per_page'
        ]);
        
        // Call NotificationService.getNotifications() with filters
        $notifications = $this->notificationService->getNotifications($filters);
        
        // Return JSON response with paginated notifications
        return response()->json([
            'success' => true,
            'data' => $notifications->items(),
            'pagination' => [
                'current_page' => $notifications->currentPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
                'last_page' => $notifications->lastPage(),
                'from' => $notifications->firstItem(),
                'to' => $notifications->lastItem(),
            ]
        ]);
    }

    /**
     * Show single notification details with roles and creator
     * 
     * @param int $id Notification ID
     * @return JsonResponse Notification details
     */
    public function show(int $id): JsonResponse
    {
        try {
            // Call NotificationService.getNotification()
            $notification = $this->notificationService->getNotification($id);
            
            // Get progress data if available
            $progressData = null;
            try {
                $progressData = $this->notificationService->getNotificationProgress($id);
            } catch (\Exception $e) {
                // Progress data may not exist yet, that's okay
            }
            
            // Return JSON response with notification details including roles and progress
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $notification->id,
                    'type' => $notification->type,
                    'data' => $notification->data,
                    'status' => $notification->status,
                    'priority' => $notification->priority,
                    'created_at' => $notification->created_at,
                    'scheduled_at' => $notification->scheduled_at,
                    'created_by' => $notification->created_by,
                    'is_editable' => $notification->is_editable,
                    'roles' => $notification->roles->map(function ($role) {
                        return [
                            'id' => $role->id,
                            'role_name' => $role->role_name,
                        ];
                    }),
                    'creator' => $notification->creator ? [
                        'id' => $notification->creator->id,
                        'name' => $notification->creator->name ?? null,
                        'email' => $notification->creator->email ?? null,
                    ] : null,
                    'progress' => $progressData,
                ]
            ]);
        } catch (\Exception $e) {
            // Handle NotificationNotFoundException with 404 response
            if (str_contains($e->getMessage(), 'Notification not found')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Notification not found',
                ], 404);
            }
            
            // Handle other exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while retrieving the notification',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Create new notification
     * 
     * @param StoreNotificationRequest $request Validated request with notification data
     * @return JsonResponse Created notification with 201 status
     */
    public function store(StoreNotificationRequest $request): JsonResponse
    {
        try {
            // Extract validated data
            $validatedData = $request->validated();
            
            // Get authenticated admin ID
            $adminId = Auth::user()->id;
            
            // Call NotificationService.create()
            $notification = $this->notificationService->create($validatedData, $adminId);
            
            // Load relationships for response
            $notification->load(['roles', 'creator']);
            
            // Return JSON response with created notification and 201 status
            return response()->json([
                'success' => true,
                'message' => 'Notification created successfully',
                'data' => [
                    'id' => $notification->id,
                    'type' => $notification->type,
                    'data' => $notification->data,
                    'status' => $notification->status,
                    'priority' => $notification->priority,
                    'created_at' => $notification->created_at,
                    'scheduled_at' => $notification->scheduled_at,
                    'created_by' => $notification->created_by,
                    'is_editable' => $notification->is_editable,
                    'roles' => $notification->roles->map(function ($role) {
                        return [
                            'id' => $role->id,
                            'role_name' => $role->role_name,
                        ];
                    }),
                    'creator' => $notification->creator ? [
                        'id' => $notification->creator->id,
                        'name' => $notification->creator->name ?? null,
                        'email' => $notification->creator->email ?? null,
                    ] : null,
                ]
            ], 201);
        } catch (\Exception $e) {
            // Handle exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while creating the notification',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update existing notification (Draft/Scheduled only)
     * 
     * @param UpdateNotificationRequest $request Validated request with updated data
     * @param int $id Notification ID
     * @return JsonResponse Updated notification
     */
    public function update(UpdateNotificationRequest $request, int $id): JsonResponse
    {
        try {
            // Extract validated data
            $validatedData = $request->validated();
            
            // Call NotificationService.update()
            $notification = $this->notificationService->update($id, $validatedData);
            
            // Load relationships for response
            $notification->load(['roles', 'creator']);
            
            // Return JSON response with updated notification
            return response()->json([
                'success' => true,
                'message' => 'Notification updated successfully',
                'data' => [
                    'id' => $notification->id,
                    'type' => $notification->type,
                    'data' => $notification->data,
                    'status' => $notification->status,
                    'priority' => $notification->priority,
                    'created_at' => $notification->created_at,
                    'scheduled_at' => $notification->scheduled_at,
                    'created_by' => $notification->created_by,
                    'is_editable' => $notification->is_editable,
                    'roles' => $notification->roles->map(function ($role) {
                        return [
                            'id' => $role->id,
                            'role_name' => $role->role_name,
                        ];
                    }),
                    'creator' => $notification->creator ? [
                        'id' => $notification->creator->id,
                        'name' => $notification->creator->name ?? null,
                        'email' => $notification->creator->email ?? null,
                    ] : null,
                ]
            ]);
        } catch (\Exception $e) {
            // Handle NotificationNotEditableException with 403 response
            if (str_contains($e->getMessage(), 'Cannot modify sent notifications')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot modify sent notifications. Only Draft or Scheduled notifications can be edited.',
                ], 403);
            }
            
            // Handle NotificationNotFoundException with 404 response
            if (str_contains($e->getMessage(), 'Notification not found')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Notification not found',
                ], 404);
            }
            
            // Handle other exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while updating the notification',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete notification
     * 
     * @param int $id Notification ID
     * @return JsonResponse Success message
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            // Call NotificationService.delete()
            $this->notificationService->delete($id);
            
            // Return JSON response with success message
            return response()->json([
                'success' => true,
                'message' => 'Notification deleted successfully',
            ]);
        } catch (\Exception $e) {
            // Handle NotificationNotFoundException with 404 response
            if (str_contains($e->getMessage(), 'Notification not found')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Notification not found',
                ], 404);
            }
            
            // Handle other exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while deleting the notification',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Send notification immediately to target members
     * 
     * @param int $id Notification ID
     * @return JsonResponse Send results with success/failure counts
     */
    public function send(int $id): JsonResponse
    {
        try {
            // Call NotificationService.sendNotification()
            $results = $this->notificationService->sendNotification($id);
            
            // Handle async processing response
            if (isset($results['status']) && $results['status'] === 'processing') {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'status' => 'processing',
                        'message' => $results['message'] ?? 'Notification is being sent in the background'
                    ]
                ]);
            }
            
            // Handle legacy sync response (if ever returned)
            return response()->json([
                'success' => true,
                'message' => 'Notification sent successfully',
                'data' => [
                    'success_count' => $results['success'] ?? 0,
                    'failure_count' => $results['failure'] ?? 0,
                    'total_members' => $results['total_members'] ?? 0,
                    'eligible_members' => $results['eligible_members'] ?? 0,
                    'device_tokens_sent' => $results['device_tokens_sent'] ?? 0,
                ]
            ]);
        } catch (\Exception $e) {
            // Handle NotificationNotFoundException with 404 response
            if (str_contains($e->getMessage(), 'Notification not found')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Notification not found',
                ], 404);
            }
            
            // Handle invalid status exception with 400 response
            if (str_contains($e->getMessage(), 'already been sent') || 
                str_contains($e->getMessage(), 'Only Draft or Scheduled')) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 400);
            }
            
            // Handle FCM quota exceeded exception with 429 response
            if (str_contains($e->getMessage(), 'quota') || 
                str_contains($e->getMessage(), 'FCM')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to send notification due to FCM service error',
                    'error' => $e->getMessage(),
                ], 429);
            }
            
            // Handle other exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while sending the notification',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all automated notification templates
     * 
     * @return JsonResponse List of automated templates
     */
    public function templates(): JsonResponse
    {
        try {
            // Call NotificationService.getTemplates()
            $templates = $this->notificationService->getTemplates();
            
            // Return JSON response with templates
            return response()->json([
                'success' => true,
                'data' => $templates->map(function ($template) {
                    return [
                        'id' => $template->id,
                        'type' => $template->type,
                        'data' => $template->data,
                        'status' => $template->status,
                        'priority' => $template->priority,
                        'created_at' => $template->created_at,
                        'scheduled_at' => $template->scheduled_at,
                        'created_by' => $template->created_by,
                        'is_editable' => $template->is_editable,
                        'roles' => $template->roles->map(function ($role) {
                            return [
                                'id' => $role->id,
                                'role_name' => $role->role_name,
                            ];
                        }),
                        'creator' => $template->creator ? [
                            'id' => $template->creator->id,
                            'name' => $template->creator->name ?? null,
                            'email' => $template->creator->email ?? null,
                        ] : null,
                    ];
                })
            ]);
        } catch (\Exception $e) {
            // Handle exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while retrieving templates',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update automated notification template
     * 
     * @param UpdateTemplateRequest $request Validated request with template data
     * @param int $id Template notification ID
     * @return JsonResponse Updated template
     */
    public function updateTemplate(UpdateTemplateRequest $request, int $id): JsonResponse
    {
        try {
            // Extract validated data
            $validatedData = $request->validated();
            
            // Call NotificationService.updateTemplate()
            $template = $this->notificationService->updateTemplate($id, $validatedData);
            
            // Return JSON response with updated template
            return response()->json([
                'success' => true,
                'message' => 'Template updated successfully',
                'data' => [
                    'id' => $template->id,
                    'type' => $template->type,
                    'data' => $template->data,
                    'status' => $template->status,
                    'priority' => $template->priority,
                    'created_at' => $template->created_at,
                    'scheduled_at' => $template->scheduled_at,
                    'created_by' => $template->created_by,
                    'is_editable' => $template->is_editable,
                    'roles' => $template->roles->map(function ($role) {
                        return [
                            'id' => $role->id,
                            'role_name' => $role->role_name,
                        ];
                    }),
                    'creator' => $template->creator ? [
                        'id' => $template->creator->id,
                        'name' => $template->creator->name ?? null,
                        'email' => $template->creator->email ?? null,
                    ] : null,
                ]
            ]);
        } catch (\Exception $e) {
            // Handle template not found with 404 response
            if (str_contains($e->getMessage(), 'Template not found')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Template not found',
                ], 404);
            }
            
            // Handle non-automated template error with 400 response
            if (str_contains($e->getMessage(), 'not an automated template')) {
                return response()->json([
                    'success' => false,
                    'message' => 'This notification is not an automated template',
                ], 400);
            }
            
            // Handle other exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while updating the template',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get notification sending progress
     * 
     * @param int $id Notification ID
     * @return JsonResponse Progress data including total recipients, sent count, failed count, percentage complete, and success rate
     */
    public function progress(int $id): JsonResponse
    {
        try {
            // Call NotificationService.getNotificationProgress()
            $progressData = $this->notificationService->getNotificationProgress($id);
            
            // Return JSON response with progress data
            return response()->json([
                'success' => true,
                'data' => $progressData
            ]);
        } catch (\Exception $e) {
            // Handle NotificationNotFoundException with 404 response
            if (str_contains($e->getMessage(), 'Notification not found')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Notification not found',
                ], 404);
            }
            
            // Handle progress not found with 404 response
            if (str_contains($e->getMessage(), 'Progress data not found')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Progress data not found for this notification',
                ], 404);
            }
            
            // Handle other exceptions with 500 response
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while retrieving notification progress',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
