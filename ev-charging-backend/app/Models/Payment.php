<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    //
    protected $fillable = [
        'member_id',
        'amount',
        'currency',
        'payment_method',
        'status',
        'transaction_id',
        'payment_method_id',
        'description',
        'metadata',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'metadata' => 'array',
    ];

    public function payable()
    {
        return $this->morphTo();
    }
    
    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
