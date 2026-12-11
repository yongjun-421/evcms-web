<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Station extends Model
{
    use HasFactory, Auditable;
    
    protected $fillable = [
        'admin_id',
        'name',
        'operator',
        'address',
        'picture',
        'latitude',
        'longitude',
        'operating_hours',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];

    protected $appends = ['available_chargers_count', 'average_rating', 'review_count', 'connector_types', 'sessions_today']; 

    public function isOpenAt($startTime, $endTime)
    {
        if (!$this->operating_hours || $this->operating_hours === '24 Hours') {
            return true;
        }

        try {
            // Logic to parse "10:00 AM - 10:00 PM"
            $hours = explode(' - ', $this->operating_hours);
            if (count($hours) !== 2) return true; // Safety fallback

            $open = Carbon::parse($hours[0])->format('H:i');
            $close = Carbon::parse($hours[1])->format('H:i');

            return $startTime >= $open && $endTime <= $close;
        } catch (\Exception $e) {
            return true; // Assume open if parse fails to avoid blocking users
        }
    }

    public function chargers()
    {
        return $this->hasMany(Charger::class)->orderBy('id', 'asc');
    }

    public function getAvailableChargersCountAttribute()
    {
        $this->loadMissing('chargers');
        return $this->chargers()->where('status', 'available')
            ->whereDoesntHave('reservations', fn ($query) => $query->unreleased())->count();
    }

    public function bookmarks()
    {
        return $this->hasMany(Bookmark::class);
    }

    public function stationReports()
    {
        return $this->hasMany(StationReport::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function getAverageRatingAttribute()
    {
        return $this->reviews()->avg('rating');
    }

    public function getConnectorTypesAttribute()
    {
        return $this->chargers->pluck('connector_type')->unique()->values()->all();
    }

    public function getReviewCountAttribute()
    {
        return $this->reviews()->count();
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }

    public function chargingSessions()
    {
        return $this->hasManyThrough(ChargingSession::class, Charger::class);
    }

    public function getOperationalStatusAttribute(): string
    {
        $this->loadMissing('chargers');
        $hasOperationalCharger = $this->chargers()
            ->where('operational_status', 'operational')
            ->exists();
        
        return $hasOperationalCharger ? 'active' : 'inactive';
    }

    public function getSessionsTodayAttribute(): int
    {
        return $this->chargingSessions()
            ->whereDate('charging_sessions.start_time', today())
            ->where('charging_sessions.status', 'completed')
            ->count();
    }

    /**
     * Scope for white labelling admin (only their stations)
     */
    public function scopeForAdmin($query, $adminId)
    {
        return $query->where('admin_id', $adminId);
    }
}
