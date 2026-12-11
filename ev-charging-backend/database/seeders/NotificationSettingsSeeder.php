<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\NotificationSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

//For testing Notification sending from admin portal
class NotificationSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all members without notification settings
        $membersWithoutSettings = Member::doesntHave('notificationSettings')->get();

        $this->command->info("Found {$membersWithoutSettings->count()} members without notification settings");

        foreach ($membersWithoutSettings as $member) {
            // Generate a fake FCM token (realistic format but invalid)
            $fakeToken = $this->generateFakeFCMToken();

            // Use DB insert to avoid any model caching issues
            DB::table('notification_settings')->insert([
                'member_id' => $member->id,
                'device_token' => $fakeToken,
                'allow_all' => true,
                'account_updates' => true,
                'charging_updates' => true,
                'reservation_updates' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->command->info("Created notification settings for member {$member->id} ({$member->full_name})");
        }

        $this->command->info("✓ Notification settings seeder completed!");
        $this->command->info("Total members with notification settings: " . Member::has('notificationSettings')->count());
    }

    /**
     * Generate a fake FCM token that looks realistic but is invalid
     * Real FCM tokens are 152-163 characters long
     *
     * @return string
     */
    private function generateFakeFCMToken(): string
    {
        // FCM tokens are base64-like strings with specific patterns
        // Format: [prefix]:[long-random-string]
        $prefix = 'fake_fcm_token_' . uniqid();
        
        // Generate a long random string to simulate FCM token length
        $randomPart = bin2hex(random_bytes(60)); // 120 characters
        
        return $prefix . ':' . $randomPart;
    }
}
