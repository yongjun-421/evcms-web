<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChargingSession extends Model
{
    //
    protected $fillable = [
        'transaction_id',
        'member_id',
        'charger_id',
        'vehicle_id',
        'evse_id',
        'connector_id',
        'id_token',
        'start_time',
        'end_time',
        'start_battery_percent',
        'end_battery_percent',
        'energy_consumed',
        'charging_percentage',
        'estimated_completion_time',
        'cost',
        'status',
        'payment_method',
        'payment_status',
        'stripe_payment_intent_id',
        'discount_amount',
        'net_cost',
        'voucher_claim_id',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'estimated_completion_time' => 'datetime',
        'energy_consumed' => 'decimal:2',
        'charging_percentage' => 'decimal:2',
        'cost' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'net_cost' => 'decimal:2',
    ];

    public function canPay(): bool
    {
        return $this->status === 'completed'
            && in_array($this->payment_status, [null, 'pending'], true)
            && in_array($this->payment_method, [null, 'wallet', 'card'], true)
            && is_numeric($this->cost)
            && (float) $this->cost >= 0;
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function charger()
    {
        return $this->belongsTo(Charger::class);
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }
    
    public function voucherClaim()
    {
        return $this->belongsTo(VoucherClaim::class, 'voucher_claim_id');
    }
}
