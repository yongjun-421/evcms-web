<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\NotificationSetting;
class NotificationSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        NotificationSetting::create([
            'member_id' => 1,
            'device_token' => '',
            'allow_all' => true,
            'account_updates' => true,
            'charging_updates' => true,
            'reservation_updates' => true,
        ]);
    }
}
