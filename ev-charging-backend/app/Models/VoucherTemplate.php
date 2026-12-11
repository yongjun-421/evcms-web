<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class VoucherTemplate extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'terms',
        'claim_type',
        'points_required',
        'discount_type',
        'discount_value',
        'min_spend',
        'discount_cap',
        'usage_limit_per_user',
        'valid_days_after_claim',
    ];

    /**
     * Get the vouchers created from this template.
     */
    public function vouchers()
    {
        return $this->hasMany(Voucher::class);
    }

    /**
     * Get the eligibility rules (Targeting) for this template.
     * 
     */
    public function eligibilities()
    {
        return $this->hasMany(VoucherEligibility::class, 'voucher_template_id');
    }
}
