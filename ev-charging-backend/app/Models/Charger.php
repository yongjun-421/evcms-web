<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Charger Model
 * 
 * This model has two separate status fields:
 * 
 * 1. status (Analytics Status):
 *    - Tracks real-time charger availability for analytics
 *    - Updated by OCPP StatusNotification messages
 *    - Values: Available, Occupied, Unavailable, Maintenance, Offline
 * 
 * 2. operational_status (Operational Status):
 *    - Tracks administrative/operational state
 *    - Auto-synced with OCPP connection status (unless under maintenance)
 *    - Values: Operational, Under Maintenance, Not Operational
 *    - Used for station status calculation
 * 
 * See docs/OPERATIONAL_STATUS_SYNC.md for detailed sync behavior.
 */
class Charger extends Model
{
    use HasFactory, Auditable;

    // Charger Status Constants (OCPP 2.0.1 Standard - Analytics Status)
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_OCCUPIED = 'occupied';
    public const STATUS_UNAVAILABLE = 'unavailable';
    public const STATUS_RESERVED = 'reserved';
    public const STATUS_UNKNOWN = 'unknown';
    public const STATUS_FAULTED = 'faulted';
    public const STATUS_MAINTENANCE = 'maintenance';
    public const STATUS_OFFLINE = 'offline';
    
    // Operational Status Constants (Admin/Maintenance Status)
    public const OPERATIONAL_STATUS_OPERATIONAL = 'operational';
    public const OPERATIONAL_STATUS_UNDER_MAINTENANCE = 'under_maintenance';
    public const OPERATIONAL_STATUS_NOT_OPERATIONAL = 'not_operational';
    
    protected $fillable = [
        'station_id',
        'connector_type',
        'power_output',
        'status',
        'operational_status',
        'fee',
        'last_maintenance',
        'ambient_temp',
        'avg_peak_temp',
        'voltage_instability',
        'error_rate',
        'sessions_today',
        'avg_peak_temp_roll_mean_14d',
        'voltage_instability_roll_mean_14d',
        'error_rate_roll_mean_14d',
        'sessions_today_roll_mean_14d',
        // OCPP 2.0.1 Integration Fields
        'charge_point_id',
        'model',
        'vendor',
        'firmware_version',
        'last_boot',
        'last_seen',
        'operational_status',
        'endpoint',
    ];

    protected $casts = [
        'last_boot' => 'datetime',
        'last_seen' => 'datetime',
        'last_maintenance' => 'datetime',
        'power_output' => 'decimal:2',
        'fee' => 'decimal:2',
    ];

    /**
     * Check if charger is available for use
     * 
     * @return bool
     */
    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_AVAILABLE;
    }

    public function station()
    {
        return $this->belongsTo(Station::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function chargingSessions()
    {
        return $this->hasMany(ChargingSession::class);
    }

    public function data()
    {
        return $this->hasMany(ChargerData::class);
    }

    public function maintenanceRecords()
    {
        return $this->hasMany(Maintenance::class);
    }

    public function ocppConnection()
    {
        return $this->hasOne(OcppConnection::class, 'charge_point_id', 'charge_point_id');
    }

    public function isOnline(): bool
    {
        // Check if there's an active OCPP connection
        $connection = $this->ocppConnection;

        if (!$connection) {
            return false;
        }

        // Check if connection status is 'connected'
        if ($connection->status !== 'connected') {
            return false;
        }

        // Check if last_seen is within the last 5 minutes (heartbeat timeout)
        if ($connection->last_seen && $connection->last_seen->diffInMinutes(now()) > 5) {
            return false;
        }

        return true;
    }

    public function scopeUnattached($query)
    {
        return $query->whereNull('station_id');
    }

    public function scopeAttached($query)
    {
        return $query->whereNotNull('station_id');
    }

    /**
     * Check if charger is available for reservation at a specific date and time
     * 
     * This method checks:
     * 1. Charger operational status (must be operational)
     * 2. No scheduled or in-progress maintenance during the requested period
     * 3. No existing reservations during the requested period
     * 
     * @param string $date Date in Y-m-d format
     * @param string $startTime Time in H:i:s format
     * @param string $endTime Time in H:i:s format
     * @return bool True if charger is available for reservation
     */
    public function isAvailableForReservation(string $date, string $startTime, string $endTime): bool
    {
        // Check if charger is operationally available
        if ($this->operational_status !== self::OPERATIONAL_STATUS_OPERATIONAL) {
            return false;
        }

        // Check for maintenance conflicts
        $hasMaintenanceConflict = $this->maintenanceRecords()
            ->whereIn('status', ['scheduled', 'in-progress'])
            ->where(function ($query) use ($date) {
                $query->where('start_date', '<=', $date)
                      ->where('end_date', '>=', $date);
            })
            ->exists();

        if ($hasMaintenanceConflict) {
            return false;
        }

        // Check for reservation conflicts using existing Reservation helper
        $hasReservationConflict = Reservation::hasOverlap(
            $this->id,
            $date,
            $startTime,
            $endTime
        );

        return !$hasReservationConflict;
    }
}
