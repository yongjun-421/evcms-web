<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * App\Models\NotificationProgress
 *
 * @property int $id
 * @property int $notification_id
 * @property int $total_recipients
 * @property int $sent_count
 * @property int $failed_count
 * @property \Illuminate\Support\Carbon|null $started_at
 * @property \Illuminate\Support\Carbon|null $completed_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read \App\Models\Notification $notification
 * @property-read float $percentage_complete
 * @property-read float $success_rate
 */
class NotificationProgress extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'notification_progress';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'notification_id',
        'total_recipients',
        'sent_count',
        'failed_count',
        'started_at',
        'completed_at',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * A notification progress record belongs to a notification.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function notification()
    {
        return $this->belongsTo(Notification::class);
    }

    /**
     * Get the percentage of notifications that have been processed.
     *
     * @return float
     */
    public function getPercentageCompleteAttribute(): float
    {
        if ($this->total_recipients === 0) {
            return 100.0;
        }

        $processed = $this->sent_count + $this->failed_count;
        return round(($processed / $this->total_recipients) * 100, 2);
    }

    /**
     * Get the success rate of sent notifications.
     *
     * @return float
     */
    public function getSuccessRateAttribute(): float
    {
        $processed = $this->sent_count + $this->failed_count;

        if ($processed === 0) {
            return 0.0;
        }

        return round(($this->sent_count / $processed) * 100, 2);
    }
}
