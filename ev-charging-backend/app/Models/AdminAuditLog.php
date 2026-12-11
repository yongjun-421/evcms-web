<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * App\Models\AdminAuditLog
 *
 * @property int $id
 * @property int|null $admin_id
 * @property string $action
 * @property string|null $entity_type
 * @property int|null $entity_id
 * @property array|null $old_data
 * @property array|null $new_data
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $http_method
 * @property string|null $endpoint_path
 * @property int|null $status_code
 * @property \Illuminate\Support\Carbon $created_at
 */
class AdminAuditLog extends Model
{
    // Action type constants
    const ACTION_CREATED = 'created';
    const ACTION_UPDATED = 'updated';
    const ACTION_DELETED = 'deleted';
    const ACTION_HTTP_REQUEST = 'http_request';
    
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'admin_audit_logs';
    
    /**
     * Indicates if the model should be timestamped.
     * We only use created_at, no updated_at since audit logs are immutable.
     *
     * @var bool
     */
    public $timestamps = false;
    
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'admin_id',
        'action',
        'entity_type',
        'entity_id',
        'old_data',
        'new_data',
        'ip_address',
        'user_agent',
        'http_method',
        'endpoint_path',
        'status_code',
    ];
    
    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'old_data' => 'array',
        'new_data' => 'array',
        'created_at' => 'datetime',
        'admin_id' => 'integer',
        'entity_id' => 'integer',
        'status_code' => 'integer',
    ];
    
    /**
     * Get the admin that performed the action.
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
    
    /**
     * Scope a query to filter by admin ID.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $adminId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByAdmin($query, $adminId)
    {
        return $query->where('admin_id', $adminId);
    }
    
    /**
     * Scope a query to filter by date range.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $startDate
     * @param string $endDate
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }
    
    /**
     * Scope a query to filter by action type.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $action
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByAction($query, $action)
    {
        return $query->where('action', $action);
    }
    
    /**
     * Scope a query to filter by entity type.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $entityType
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByEntity($query, $entityType)
    {
        return $query->where('entity_type', $entityType);
    }
    
    /**
     * Scope a query to filter by status code.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $statusCode
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByStatusCode($query, $statusCode)
    {
        return $query->where('status_code', $statusCode);
    }
    
    /**
     * The "booted" method of the model.
     * Apply default ordering by created_at descending.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('ordered', function ($query) {
            $query->orderBy('created_at', 'desc');
        });
    }
}
