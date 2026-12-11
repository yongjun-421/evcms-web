<?php

namespace App\Services\Admin;

use App\Models\Notification;
use App\Models\NotificationRole;
use App\Models\Member;
use App\Services\V1\FCMService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Class NotificationService
 * 
 * Handles core business logic for notification management including
 * CRUD operations, sending notifications via FCM, and managing
 * automated notification templates.
 */
class NotificationService
{
    /**
     * FCM Service for sending push notifications
     *
     * @var FCMService
     */
    private FCMService $fcmService;

    /**
     * Initialize NotificationService with FCMService dependency
     *
     * @param FCMService $fcmService
     * @return void
     */
    public function __construct(FCMService $fcmService)
    {
        $this->fcmService = $fcmService;
    }

    /**
     * Create a new notification with associated roles
     *
     * @param array $data Notification data (type, priority, data, roles, scheduled_at)
     * @param int $adminId ID of the admin creating the notification
     * @return Notification Created notification model
     */
    public function create(array $data, int $adminId): Notification
    {
        return DB::transaction(function () use ($data, $adminId) {
            // Determine status based on scheduled_at
            $status = isset($data['scheduled_at']) && $data['scheduled_at'] ? 'Scheduled' : 'Draft';
            
            // Create the notification
            $notification = Notification::create([
                'type' => $data['type'],
                'data' => $data['data'],
                'status' => $status,
                'priority' => $data['priority'],
                'created_at' => now(),
                'scheduled_at' => $data['scheduled_at'] ?? null,
                'created_by' => $adminId,
            ]);
            
            // Create associated notification_roles records
            if (isset($data['roles']) && is_array($data['roles'])) {
                foreach ($data['roles'] as $role) {
                    NotificationRole::create([
                        'notification_id' => $notification->id,
                        'role_name' => $role,
                    ]);
                }
            }
            
            // Create notification_roles for membership tiers (optional tier filtering)
            // Store as "tier:{id}" format to distinguish from role names
            if (isset($data['membership_tiers']) && is_array($data['membership_tiers']) && count($data['membership_tiers']) > 0) {
                foreach ($data['membership_tiers'] as $tierId) {
                    NotificationRole::create([
                        'notification_id' => $notification->id,
                        'role_name' => "tier:{$tierId}",
                    ]);
                }
            }
            
            return $notification;
        });
    }

    /**
     * Update an existing notification
     * Validates that notification is editable (Draft or Scheduled status only)
     *
     * @param int $id Notification ID
     * @param array $data Updated notification data
     * @return Notification Updated notification model
     * @throws \Exception If notification is not found or not editable
     */
    public function update(int $id, array $data): Notification
    {
        return DB::transaction(function () use ($id, $data) {
            // Find the notification
            $notification = Notification::find($id);
            
            if (!$notification) {
                throw new \Exception('Notification not found');
            }
            
            // Validate notification is editable
            if (!$notification->is_editable) {
                throw new \Exception('Cannot modify sent notifications. Only Draft or Scheduled notifications can be edited.');
            }
            
            // Prepare update data
            $updateData = [];
            
            if (isset($data['type'])) {
                $updateData['type'] = $data['type'];
            }
            
            if (isset($data['data'])) {
                $updateData['data'] = $data['data'];
            }
            
            if (isset($data['priority'])) {
                $updateData['priority'] = $data['priority'];
            }
            
            if (isset($data['scheduled_at'])) {
                $updateData['scheduled_at'] = $data['scheduled_at'];
                // Update status to Scheduled if scheduled_at is provided
                if ($data['scheduled_at']) {
                    $updateData['status'] = 'Scheduled';
                }
            }
            
            // Update the notification
            $notification->update($updateData);
            
            // Sync notification_roles if roles or membership_tiers are provided
            if (isset($data['roles']) || isset($data['membership_tiers'])) {
                // Delete existing roles
                NotificationRole::where('notification_id', $notification->id)->delete();
                
                // Create new roles
                if (isset($data['roles']) && is_array($data['roles'])) {
                    foreach ($data['roles'] as $role) {
                        NotificationRole::create([
                            'notification_id' => $notification->id,
                            'role_name' => $role,
                        ]);
                    }
                }
                
                // Create notification_roles for membership tiers
                // Store as "tier:{id}" format to distinguish from role names
                if (isset($data['membership_tiers']) && is_array($data['membership_tiers']) && count($data['membership_tiers']) > 0) {
                    foreach ($data['membership_tiers'] as $tierId) {
                        NotificationRole::create([
                            'notification_id' => $notification->id,
                            'role_name' => "tier:{$tierId}",
                        ]);
                    }
                }
            }
            
            // Refresh the notification to get updated data
            $notification->refresh();
            
            return $notification;
        });
    }

    /**
     * Delete a notification and its associated roles
     * Cascade deletes notification_roles automatically via foreign key constraint
     *
     * @param int $id Notification ID
     * @return bool True if deletion was successful
     * @throws \Exception If notification is not found
     */
    public function delete(int $id): bool
    {
        // Find the notification
        $notification = Notification::find($id);
        
        if (!$notification) {
            throw new \Exception('Notification not found');
        }
        
        // Delete the notification (cascade deletes notification_roles automatically)
        return $notification->delete();
    }

    /**
     * Get paginated list of notifications with filters
     *
     * @param array $filters Filter criteria (search, status, type, priority, role, date_from, date_to, sort_by, sort_order, per_page)
     * @return LengthAwarePaginator Paginated notification results
     */
    public function getNotifications(array $filters): LengthAwarePaginator
    {
        $query = Notification::query();
        
        // Apply search filter on type, title (from data JSON), and body (from data JSON)
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('type', 'like', "%{$search}%")
                  ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(data, '$.title')) LIKE ?", ["%{$search}%"])
                  ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(data, '$.body')) LIKE ?", ["%{$search}%"]);
            });
        }
        
        // Apply status filter using model scope
        if (!empty($filters['status'])) {
            $query->status($filters['status']);
        }
        
        // Apply type filter using model scope
        if (!empty($filters['type'])) {
            $query->type($filters['type']);
        }
        
        // Apply priority filter using model scope
        if (!empty($filters['priority'])) {
            $query->priority($filters['priority']);
        }
        
        // Apply role filter by joining notification_roles table
        if (!empty($filters['role'])) {
            $query->whereHas('roles', function ($q) use ($filters) {
                $q->where('role_name', $filters['role']);
            });
        }
        
        // Apply date range filter on created_at and scheduled_at
        if (!empty($filters['date_from'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('created_at', '>=', $filters['date_from'])
                  ->orWhere('scheduled_at', '>=', $filters['date_from']);
            });
        }
        
        if (!empty($filters['date_to'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('created_at', '<=', $filters['date_to'])
                  ->orWhere('scheduled_at', '<=', $filters['date_to']);
            });
        }
        
        // Apply sorting by specified column and order
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = $filters['sort_order'] ?? 'desc';
        $query->orderBy($sortBy, $sortOrder);
        
        // Get per_page value or default to 15
        $perPage = $filters['per_page'] ?? 15;
        
        // Return paginated results with roles relationship eager loaded
        return $query->with(['roles', 'creator'])->paginate($perPage);
    }

    /**
     * Get single notification with relationships
     *
     * @param int $id Notification ID
     * @return Notification Notification model with roles and creator relationships
     * @throws \Exception If notification is not found
     */
    public function getNotification(int $id): Notification
    {
        // Retrieve notification with eager loaded relationships
        $notification = Notification::with(['roles', 'creator'])->find($id);
        
        if (!$notification) {
            throw new \Exception('Notification not found');
        }
        
        return $notification;
    }

    /**
     * Send notification asynchronously via queue
     *
     * @param int $id Notification ID
     * @return array Array with processing status message
     * @throws \Exception If notification is not found or has invalid status
     */
    public function sendNotification(int $id): array
    {
        return DB::transaction(function () use ($id) {
            // Retrieve notification with roles
            $notification = Notification::with('roles')->find($id);
            
            if (!$notification) {
                throw new \Exception('Notification not found');
            }
            
            // Validate status is Draft or Scheduled
            if (!in_array($notification->status, [Notification::STATUS_DRAFT, Notification::STATUS_SCHEDULED])) {
                throw new \Exception('Notification has already been sent. Only Draft or Scheduled notifications can be sent.');
            }
            
            // Change status to "Sending"
            $notification->update([
                'status' => Notification::STATUS_SENDING,
            ]);
            
            // Dispatch SendNotificationJob instead of synchronous processing
            \App\Jobs\SendNotificationJob::dispatch($id);
            
            // Return immediately with message about async processing
            return [
                'success' => true,
                'status' => 'processing',
                'message' => 'Notification is being sent in the background',
            ];
        });
    }

    /**
     * Get all members that should receive the notification based on roles
     *
     * @param Notification $notification Notification model with roles loaded
     * @return Collection Collection of Member models with notificationSettings
     */
    private function getMembersForNotification(Notification $notification): Collection
    {
        $members = collect();
        
        // Load roles if not already loaded
        if (!$notification->relationLoaded('roles')) {
            $notification->load('roles');
        }
        
        // Get all role names from notification_roles
        $roles = $notification->roles;
        
        foreach ($roles as $role) {
            $roleName = $role->role_name;
            
            // Handle "All Users" role - return all members
            if (strtolower($roleName) === 'all users') {
                return Member::with('notificationSettings')->get();
            }
            
            // Try to get members by plan name
            $membersByPlan = $this->getMembersByPlan($roleName);
            $members = $members->merge($membersByPlan);
            
            // Try to get members by tier name
            $membersByTier = $this->getMembersByTier($roleName);
            $members = $members->merge($membersByTier);
        }
        
        // Remove duplicates by member ID and return unique members
        return $members->unique('id');
    }

    /**
     * Get members with active membership plan matching plan name
     *
     * @param string $planName Membership plan name
     * @return Collection Collection of Member models
     */
    private function getMembersByPlan(string $planName): Collection
    {
        return Member::whereHas('planRecords', function ($query) use ($planName) {
            $query->active()
                  ->where('plan_name', $planName);
        })
        ->with('notificationSettings')
        ->get();
    }

    /**
     * Get members with current membership tier matching tier name
     *
     * @param string $tierName Membership tier name
     * @return Collection Collection of Member models
     */
    private function getMembersByTier(string $tierName): Collection
    {
        return Member::whereHas('tierRecords', function ($query) use ($tierName) {
            $query->current()
                  ->where('tier_name', $tierName);
        })
        ->with('notificationSettings')
        ->get();
    }

    /**
     * Check if notification should be sent to member based on preferences
     *
     * @param Member $member Member model with notificationSettings loaded
     * @param string $notificationType Notification type (manual, promotional, automated, personal)
     * @return bool True if notification should be sent
     */
    private function shouldSendToMember(Member $member, string $notificationType): bool
    {
        // Load notification settings if not already loaded
        if (!$member->relationLoaded('notificationSettings')) {
            $member->load('notificationSettings');
        }
        
        $settings = $member->notificationSettings;
        
        // Check if member has notification settings
        if (!$settings) {
            return false;
        }
        
        // Check if member has device_token
        if (empty($settings->device_token)) {
            return false;
        }
        
        // If allow_all is true, send all notifications
        if ($settings->allow_all) {
            return true;
        }
        
        // Check specific category flags based on notification type
        switch ($notificationType) {
            case 'automated':
                // Automated notifications are charging-related
                return $settings->charging_updates ?? false;
                
            case 'personal':
                // Personal notifications are account-related
                return $settings->account_updates ?? false;
                
            case 'manual':
            case 'promotional':
                // Manual and promotional notifications require allow_all or account_updates
                return $settings->account_updates ?? false;
                
            default:
                // Unknown notification type - don't send
                return false;
        }
    }

    /**
     * Get all automated notification templates
     * Retrieves all notifications with type "automated"
     *
     * @return Collection Collection of automated notification templates
     */
    public function getTemplates(): Collection
    {
        return Notification::where('type', 'automated')
            ->with(['roles', 'creator'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Create a new automated notification template
     * Creates a notification with type "automated"
     *
     * @param array $data Template data (must include type, priority, data, roles)
     * @return Notification Created template notification
     */
    public function createTemplate(array $data): Notification
    {
        return DB::transaction(function () use ($data) {
            // Force type to "automated" for templates
            $data['type'] = 'automated';
            
            // Templates start as Draft status (can be enabled/disabled via status field)
            $status = $data['status'] ?? 'Draft';
            
            // Create the template notification
            $notification = Notification::create([
                'type' => 'automated',
                'data' => $data['data'],
                'status' => $status,
                'priority' => $data['priority'],
                'created_at' => now(),
                'scheduled_at' => null, // Templates don't have scheduled_at
                'created_by' => $data['created_by'] ?? null,
            ]);
            
            // Create associated notification_roles records
            if (isset($data['roles']) && is_array($data['roles'])) {
                foreach ($data['roles'] as $role) {
                    NotificationRole::create([
                        'notification_id' => $notification->id,
                        'role_name' => $role,
                    ]);
                }
            }
            
            return $notification->load(['roles', 'creator']);
        });
    }

    /**
     * Update an automated notification template
     * Updates a notification template while ensuring type remains "automated"
     *
     * @param int $id Template notification ID
     * @param array $data Updated template data
     * @return Notification Updated template notification
     * @throws \Exception If template is not found or is not an automated template
     */
    public function updateTemplate(int $id, array $data): Notification
    {
        return DB::transaction(function () use ($id, $data) {
            // Find the template notification
            $notification = Notification::find($id);
            
            if (!$notification) {
                throw new \Exception('Template not found');
            }
            
            // Verify it's an automated template
            if ($notification->type !== 'automated') {
                throw new \Exception('This notification is not an automated template');
            }
            
            // Prepare update data
            $updateData = [];
            
            // Type must remain "automated" for templates
            $updateData['type'] = 'automated';
            
            if (isset($data['data'])) {
                $updateData['data'] = $data['data'];
            }
            
            if (isset($data['priority'])) {
                $updateData['priority'] = $data['priority'];
            }
            
            // Templates can be enabled/disabled via status field
            if (isset($data['status'])) {
                $updateData['status'] = $data['status'];
            }
            
            // Update the template notification
            $notification->update($updateData);
            
            // Sync notification_roles if roles are provided
            if (isset($data['roles']) && is_array($data['roles'])) {
                // Delete existing roles
                NotificationRole::where('notification_id', $notification->id)->delete();
                
                // Create new roles
                foreach ($data['roles'] as $role) {
                    NotificationRole::create([
                        'notification_id' => $notification->id,
                        'role_name' => $role,
                    ]);
                }
            }
            
            // Refresh and return the notification with relationships
            return $notification->fresh(['roles', 'creator']);
        });
    }

    /**
     * Trigger automated notification for charging event
     *
     * @param string $eventType Charging event type (Charging Started, Charging Progress, etc.)
     * @param Member $member Member to send notification to
     * @param array $sessionData Charging session data for placeholder replacement
     * @return void
     */
    public function triggerChargingNotification(string $eventType, Member $member, array $sessionData): void
    {
        // Retrieve active automated template matching the event type
        // Use database-agnostic JSON query (works with both MySQL and PostgreSQL)
        $template = Notification::where('type', 'automated')
            ->where('status', 'Draft') // Draft status means template is active/enabled
            ->whereRaw("data->>'title' LIKE ?", ["%{$eventType}%"])
            ->first();
        
        // If no active template found, return early
        if (!$template) {
            return;
        }
        
        // Check member preferences using shouldSendToMember()
        if (!$this->shouldSendToMember($member, 'automated')) {
            return;
        }
        
        // Load notification settings to get device token
        if (!$member->relationLoaded('notificationSettings')) {
            $member->load('notificationSettings');
        }
        
        // Check if member has device token
        $deviceToken = $member->notificationSettings?->device_token;
        if (!$deviceToken) {
            return;
        }
        
        // Replace placeholders in template data with session data
        $notificationData = $this->replacePlaceholders($template->data, $sessionData);
        
        // Send notification via FCMService
        $this->fcmService->sendToToken($deviceToken, $notificationData);
        
        // Determine member's tier or plan for role_name
        $roleName = $this->getMemberRoleName($member);
        
        // Create notification record with type "automated", status "Sent"
        DB::transaction(function () use ($template, $notificationData, $roleName) {
            $notification = Notification::create([
                'type' => 'automated',
                'data' => $notificationData,
                'status' => 'Sent',
                'priority' => $template->priority,
                'created_at' => now(),
                'scheduled_at' => null,
                'created_by' => $template->created_by,
            ]);
            
            // Create notification_role record with member's tier/plan
            NotificationRole::create([
                'notification_id' => $notification->id,
                'role_name' => $roleName,
            ]);
        });
    }
    
    /**
     * Replace placeholders in notification data with session data
     *
     * @param array $templateData Template notification data with placeholders
     * @param array $sessionData Charging session data
     * @return array Notification data with replaced placeholders
     */
    private function replacePlaceholders(array $templateData, array $sessionData): array
    {
        $data = $templateData;
        
        // Replace placeholders in title
        if (isset($data['title'])) {
            $data['title'] = $this->replacePlaceholderString($data['title'], $sessionData);
        }
        
        // Replace placeholders in body
        if (isset($data['body'])) {
            $data['body'] = $this->replacePlaceholderString($data['body'], $sessionData);
        }
        
        return $data;
    }
    
    /**
     * Replace placeholders in a string with session data values
     *
     * @param string $text Text with placeholders (e.g., "Progress: {progress}%")
     * @param array $sessionData Session data with values
     * @return string Text with replaced placeholders
     */
    private function replacePlaceholderString(string $text, array $sessionData): string
    {
        foreach ($sessionData as $key => $value) {
            // Replace {key} with value
            $text = str_replace("{{$key}}", $value, $text);
        }
        
        return $text;
    }
    
    /**
     * Get member's role name (tier or plan) for notification record
     *
     * @param Member $member Member model
     * @return string Role name (tier name, plan name, or "Member")
     */
    private function getMemberRoleName(Member $member): string
    {
        // Load current tier if not loaded
        if (!$member->relationLoaded('currentTier')) {
            $member->load('currentTier');
        }
        
        // Try to get current tier name
        if ($member->currentTier) {
            return $member->currentTier->tier_name;
        }
        
        // Load current plan if not loaded
        if (!$member->relationLoaded('currentPlan')) {
            $member->load('currentPlan');
        }
        
        // Try to get current plan name
        if ($member->currentPlan) {
            return $member->currentPlan->plan_name;
        }
        
        // Default to "Member" if no tier or plan found
        return 'Member';
    }

    /**
     * Get notification progress data
     *
     * @param int $id Notification ID
     * @return array Progress data with total_recipients, sent_count, failed_count, percentage_complete, success_rate, started_at, completed_at
     * @throws \Exception If notification is not found
     */
    public function getNotificationProgress(int $id): array
    {
        // Load notification with progress relationship
        $notification = Notification::with('progress')->find($id);
        
        if (!$notification) {
            throw new \Exception('Notification not found');
        }
        
        // Handle case where progress doesn't exist yet
        if (!$notification->progress) {
            return [
                'total_recipients' => 0,
                'sent_count' => 0,
                'failed_count' => 0,
                'percentage_complete' => 0.0,
                'success_rate' => 0.0,
                'started_at' => null,
                'completed_at' => null,
            ];
        }
        
        $progress = $notification->progress;
        
        // Return array with progress data
        return [
            'total_recipients' => $progress->total_recipients,
            'sent_count' => $progress->sent_count,
            'failed_count' => $progress->failed_count,
            'percentage_complete' => $progress->percentage_complete,
            'success_rate' => $progress->success_rate,
            'started_at' => $progress->started_at?->toIso8601String(),
            'completed_at' => $progress->completed_at?->toIso8601String(),
        ];
    }
}
