<?php

namespace App\Observers;

use App\Models\AdminAuditLog;
use App\Services\Admin\AuditContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * AuditObserver
 * 
 * Global Eloquent observer that captures model changes and creates audit logs.
 * This observer listens to created, updated, and deleted events on models
 * that use the Auditable trait.
 * 
 * The observer combines HTTP context (from AuditContext service) with
 * database change information to create comprehensive audit logs.
 * 
 */
class AuditObserver
{
    /**
     * The AuditContext service instance
     *
     * @var AuditContext
     */
    protected AuditContext $auditContext;

    /**
     * Create a new observer instance.
     *
     * @param AuditContext $auditContext
     */
    public function __construct(AuditContext $auditContext)
    {
        $this->auditContext = $auditContext;
    }

    /**
     * Handle the Model "created" event.
     * 
     *
     * @param Model $model
     * @return void
     */
    public function created(Model $model): void
    {
        $this->logModelChange($model, AdminAuditLog::ACTION_CREATED);
    }

    /**
     * Handle the Model "updated" event.
     * 
     *
     * @param Model $model
     * @return void
     */
    public function updated(Model $model): void
    {
        $this->logModelChange($model, AdminAuditLog::ACTION_UPDATED);
    }

    /**
     * Handle the Model "deleted" event.
     * 
     *
     * @param Model $model
     * @return void
     */
    public function deleted(Model $model): void
    {
        $this->logModelChange($model, AdminAuditLog::ACTION_DELETED);
    }

    /**
     * Log a model change to the audit log.
     * 
     * This method combines HTTP context from the AuditContext service with
     * model change information to create a comprehensive audit log entry.
     * 
     *
     * @param Model $model The model being changed
     * @param string $action The action type (created, updated, deleted)
     * @return void
     */
    protected function logModelChange(Model $model, string $action): void
    {
        try {
            // Prevent infinite recursion - don't audit the audit log itself
            if ($model instanceof AdminAuditLog) {
                return;
            }

            // Get HTTP context from the AuditContext service
            $context = $this->auditContext->getContext();

            // Prepare old and new data based on action type
            $oldData = null;
            $newData = null;

            if ($action === AdminAuditLog::ACTION_CREATED) {
                // For created events, capture the new data
                $newData = $this->sanitizeData($model->getAttributes());
            } elseif ($action === AdminAuditLog::ACTION_UPDATED) {
                // For updated events, capture both old and new data
                // getOriginal() returns the data before changes
                $oldData = $this->sanitizeData($model->getOriginal());
                $newData = $this->sanitizeData($model->getAttributes());
            } elseif ($action === AdminAuditLog::ACTION_DELETED) {
                // For deleted events, capture the old data
                $oldData = $this->sanitizeData($model->getAttributes());
            }

            // Exclude fields specified by the model
            if (method_exists($model, 'getAuditExcludedFields')) {
                $excludedFields = $model->getAuditExcludedFields();
                if (!empty($excludedFields)) {
                    $oldData = $oldData ? array_diff_key($oldData, array_flip($excludedFields)) : null;
                    $newData = $newData ? array_diff_key($newData, array_flip($excludedFields)) : null;
                }
            }

            // Create the audit log entry
            AdminAuditLog::create([
                'admin_id' => $context['admin_id'] ?? null,
                'action' => $action,
                'entity_type' => get_class($model),
                'entity_id' => $model->getKey(),
                'old_data' => $oldData,
                'new_data' => $newData,
                'ip_address' => $context['ip_address'] ?? null,
                'user_agent' => $context['user_agent'] ?? null,
                'http_method' => $context['http_method'] ?? null,
                'endpoint_path' => $context['endpoint_path'] ?? null,
                'status_code' => $context['status_code'] ?? null,
            ]);

        } catch (\Exception $e) {
            // Log the error but don't throw - we don't want audit failures
            // to break the application
            Log::error('Failed to create audit log', [
                'model' => get_class($model),
                'model_id' => $model->getKey(),
                'action' => $action,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    /**
     * Sanitize data by masking sensitive fields.
     * 
     * This method replaces sensitive field values with asterisks to prevent
     * sensitive information from being stored in audit logs.
     * 
     *
     * @param array $data The data to sanitize
     * @return array The sanitized data with sensitive fields masked
     */
    protected function sanitizeData(array $data): array
    {
        // Get sensitive fields from config
        $sensitiveFields = config('audit.sensitive_fields', [
            'password',
            'token',
            'credit_card',
            'cvv',
            'ssn',
            'api_key',
            'secret',
            'access_token',
            'refresh_token',
        ]);

        // Mask sensitive fields
        foreach ($data as $key => $value) {
            // Check if the field name contains any sensitive keywords
            foreach ($sensitiveFields as $sensitiveField) {
                if (stripos($key, $sensitiveField) !== false) {
                    $data[$key] = '********';
                    break;
                }
            }
        }

        return $data;
    }
}

