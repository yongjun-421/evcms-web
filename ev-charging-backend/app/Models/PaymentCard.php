<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentCard extends Model
{
    //
    protected $fillable = [
        'member_id',
        'payment_method_id',
        'card_type',
        'card_no',
        'exp_month',
        'exp_year',
        'fingerprint',
        'is_default',
        'status'
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
