<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TierBenefit extends Model
{
    use HasFactory;

    protected $fillable = ['membership_tier_id', 'benefit'];
    public $timestamps = false; 

    /**
     * A benefit belongs to one membership tier (inverse one-to-many).
     */
    public function tier()
    {
        return $this->belongsTo(MembershipTier::class, 'membership_tier_id');
    }
}
