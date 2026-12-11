<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Member extends Authenticatable
{
    use HasApiTokens, HasFactory, SoftDeletes, Notifiable, Auditable;

    protected $fillable = [
        'full_name',
        'email',
        'phone_no',
        'password',
        'refer_code',
        'referrer_id',
        'status',
        'banned_until',
    ];

    public function bookmarks()
    {
        return $this->hasMany(Bookmark::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function chargingSessions()
    {
        return $this->hasMany(ChargingSession::class);
    }

    public function notificationSettings()
    {
        return $this->hasOne(NotificationSetting::class);
    }

    public function feedbacks()
    {
        return $this->hasMany(Feedback::class);
    }

    public function stationReports()
    {
        return $this->hasMany(StationReport::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function points()
    {
        return $this->hasOne(MemberPoint::class);
    }

    public function pointHistories()
    {
        return $this->hasMany(PointHistory::class);
    }

    public function tierRecords()
    {
        return $this->hasMany(MembershipTierRecord::class);
    }

    public function planRecords()
    {
        return $this->hasMany(MembershipPlanRecord::class);
    }

    public function currentPlan()
    {
        return $this->hasOne(MembershipPlanRecord::class)
            ->whereDate('start_date', '<=', now())
            ->whereDate('end_date', '>=', now())
            ->orderBy('id', 'desc');
    }

    public function latestPlanRecord()
    {
        return $this->hasOne(MembershipPlanRecord::class)->latestOfMany();
    }

    public function currentTier()
    {
        return $this->hasOne(MembershipTierRecord::class)
            ->whereNull('end_date');
    }

    public function routeNotificationForFcm()
    {
        return $this->notificationSettings?->device_token;
    }

    public function trips()
    {
        return $this->hasMany(Trip::class);
    }

    /**
     * Get the member who referred this user.
     * Self-referencing BelongsTo relationship.
     */
    public function referrer()
    {
        return $this->belongsTo(Member::class, 'referrer_id');
    }

    /**
     * Get the list of members referred by this user.
     * Self-referencing HasMany relationship.
     */
    public function referrals()
    {
        return $this->hasMany(Member::class, 'referrer_id');
    }

    /**
     * Get the voucher claims history for this member.
     */
    public function voucherClaims()
    {
        return $this->hasMany(VoucherClaim::class);
    }

    /**
     * Get the progress trackers for various programs.
     */
    public function progressTrackers()
    {
        return $this->hasMany(UserProgressTracker::class);
    }

    public function paymentCards()
    {
        return $this->hasMany(PaymentCard::class);
    }

    public function wallet()
    {
        return $this->hasOne(Wallet::class);
    }
}
