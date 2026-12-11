<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MembershipTier extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = [
        'name',
        'color',
        'start_point',
        'end_point',
        'discount_rate',
        'description',
        'status',
    ];

    /**
     * A tier can have many benefits (one-to-many).
     */
    public function benefits()
    {
        return $this->hasMany(TierBenefit::class);
    }
}
