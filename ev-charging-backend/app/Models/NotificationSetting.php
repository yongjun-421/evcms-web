<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationSetting extends Model
{
    //
    protected $table = 'notification_settings';

    protected $fillable = [
        'member_id',
        'device_token',
        'allow_all',
        'account_updates',
        'charging_updates',
        'reservation_updates',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
