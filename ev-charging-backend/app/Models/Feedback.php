<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Feedback extends Model
{
    //
    protected $table = 'feedbacks';
    
    protected $fillable = [
        'member_id',
        'reason',
        'description',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
