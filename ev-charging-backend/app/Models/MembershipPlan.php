<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MembershipPlan extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = [
        'name',
        'description',
        'duration_value',
        'duration_unit',
        'duration_in_days',
        'point_rate',
        'extra_discount',
        'price',
        'status',
    ];

    /**
     *  A plan can have many benefits (one-to-many).
     */
    public function benefits()
    {
        return $this->hasMany(PlanBenefit::class);
    }
}
