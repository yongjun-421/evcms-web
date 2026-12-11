<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Voucher extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = [
        'voucher_template_id',
        'code',
        'name',
        'claim_type',
        'points_required',
        'description',
        'terms',
        'discount_type',
        'discount_value',
        'min_spend',
        'discount_cap',
        'total_stock',
        'stock_left',
        'usage_limit_per_user',
        'start_date',
        'end_date',
        'valid_days_after_claim',
        'status',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];

    /**
     * Get the template this voucher was based on.
     */
    public function template()
    {
        return $this->belongsTo(VoucherTemplate::class, 'voucher_template_id');
    }

    /**
     * Get the eligibility rules (Targeting) for this voucher.
     * 
     */
    public function eligibilities()
    {
        return $this->hasMany(VoucherEligibility::class, 'voucher_id');
    }

    /**
     * Get the claims history for this voucher.
     */
    public function claims()
    {
        return $this->hasMany(VoucherClaim::class);
    }
}
