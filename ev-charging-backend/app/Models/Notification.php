<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * App\Models\Notification
 *
 * @property int $id
 * @property string $type
 * @property array $data
 * @property string $status
 * @property string $priority
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon|null $scheduled_at
 * @property int $created_by
 */
class Notification extends Model
{
    use HasFactory, Auditable;

    /**
     * Status constants
     */
    const STATUS_DRAFT = 'Draft';
    const STATUS_SCHEDULED = 'Scheduled';
    const STATUS_SENDING = 'Sending';
    const STATUS_SENT = 'Sent';
    const STATUS_FAILED = 'Failed';
    const STATUS_CANCELLED = 'Cancelled';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'type',
        'data',
        'status',
        'priority',
        'created_at',
        'scheduled_at',
        'created_by',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'data' => 'array',
        'created_at' => 'datetime',
        'scheduled_at' => 'datetime',
    ];

    /**
     * Disable automatic updated_at timestamp.
     * Notifications don't have an updated_at field.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * A notification has many target roles.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function roles()
    {
        return $this->hasMany(NotificationRole::class);
    }

    /**
     * A notification belongs to an admin creator.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    /**
     * A notification has one progress record.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function progress()
    {
        return $this->hasOne(NotificationProgress::class);
    }

    /**
     * Scope a query to filter by status.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $status
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to filter by type.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $type
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope a query to filter by priority.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $priority
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopePriority($query, string $priority)
    {
        return $query->where('priority', $priority);
    }

    /**
     * Scope a query to filter notifications scheduled before a given datetime.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param \Illuminate\Support\Carbon $datetime
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeScheduledBefore($query, $datetime)
    {
        return $query->where('scheduled_at', '<=', $datetime);
    }

    /**
     * Scope a query to filter notifications with Draft status.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'Draft');
    }

    /**
     * Scope a query to filter notifications with Scheduled status.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeScheduled($query)
    {
        return $query->where('status', 'Scheduled');
    }

    /**
     * Scope a query to filter notifications with Sent status.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSent($query)
    {
        return $query->where('status', 'Sent');
    }

    /**
     * Scope a query to filter notifications with Sending status.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSending($query)
    {
        return $query->where('status', self::STATUS_SENDING);
    }

    /**
     * Determine if the notification is editable.
     * Only Draft and Scheduled notifications can be edited.
     * Sending and Cancelled notifications cannot be edited.
     *
     * @return bool
     */
    public function getIsEditableAttribute(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_SCHEDULED]);
    }
}
