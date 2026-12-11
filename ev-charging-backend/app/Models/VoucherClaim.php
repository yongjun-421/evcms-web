<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class VoucherClaim extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'voucher_id',
        'member_id',
        'status',
        'claimed_at',
        'redeemed_at',
        'expiry_date',

        // Snapshot Fields
        'claimed_voucher_code',
        'claimed_voucher_name',
        'claimed_description', 
        'claimed_terms',      
        'claimed_claim_type',
        'claimed_discount_type',
        'claimed_discount_value',
        'claimed_min_spend',
        'claimed_discount_cap',
    ];

    protected $casts = [
        'claimed_at' => 'datetime',
        'redeemed_at' => 'datetime',
        'expiry_date' => 'datetime',
    ];

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
