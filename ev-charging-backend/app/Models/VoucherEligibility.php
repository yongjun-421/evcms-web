<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VoucherEligibility extends Model
{
    use HasFactory;

    public $timestamps = false; 

    protected $fillable = [
        'voucher_id',
        'voucher_template_id',
        'membership_tier_id',
        'membership_plan_id',
        'member_id',
    ];

    /**
     * Get the associated membership tier, if applicable.
     */
    public function tier()
    {
        return $this->belongsTo(MembershipTier::class, 'membership_tier_id');
    }

    /**
     * Get the associated membership plan, if applicable.
     */
    public function plan()
    {
        return $this->belongsTo(MembershipPlan::class, 'membership_plan_id');
    }

    /**
     * Get the associated specific member, if applicable.
     */
    public function member()
    {
        return $this->belongsTo(Member::class, 'member_id');
    }
}
