<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlanBenefit extends Model
{
    use HasFactory;

    protected $fillable = ['membership_plan_id', 'benefit'];
    public $timestamps = false; 

    /**
     * A benefit belongs to one membership plan (inverse one-to-many).
     */
    public function plan()
    {
        return $this->belongsTo(MembershipPlan::class, 'membership_plan_id');
    }
}
