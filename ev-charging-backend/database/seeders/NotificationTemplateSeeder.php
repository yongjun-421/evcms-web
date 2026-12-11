<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NotificationTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the first admin ID, or use 1 as default
        $adminId = DB::table('admins')->first()->id ?? 1;

        $templates = [
            [
                'type' => 'automated',
                'data' => json_encode([
                    'title' => 'Charging Started',
                    'body' => 'Your vehicle charging session has begun.',
                    'action' => [
                        'type' => 'navigate',
                        'screen' => 'charging_session'
                    ]
                ]),
                'status' => 'Draft',
                'priority' => 'medium',
                'created_at' => now(),
                'scheduled_at' => null,
                'created_by' => $adminId
            ],
            [
                'type' => 'automated',
                'data' => json_encode([
                    'title' => 'Charging Progress',
                    'body' => 'Your vehicle is {{progress}}% charged.',
                    'action' => [
                        'type' => 'navigate',
                        'screen' => 'charging_session'
                    ]
                ]),
                'status' => 'Draft',
                'priority' => 'low',
                'created_at' => now(),
                'scheduled_at' => null,
                'created_by' => $adminId,
            ],
            [
                'type' => 'automated',
                'data' => json_encode([
                    'title' => 'Charging Complete',
                    'body' => 'Your vehicle is fully charged and ready to go!',
                    'action' => [
                        'type' => 'navigate',
                        'screen' => 'charging_session'
                    ]
                ]),
                'status' => 'Draft',
                'priority' => 'high',
                'created_at' => now(),
                'scheduled_at' => null,
                'created_by' => $adminId,
            ],
            [
                'type' => 'automated',
                'data' => json_encode([
                    'title' => 'Charging Interrupted',
                    'body' => 'Your charging session was interrupted. Please check your vehicle.',
                    'action' => [
                        'type' => 'navigate',
                        'screen' => 'charging_session'
                    ]
                ]),
                'status' => 'Draft',
                'priority' => 'high',
                'created_at' => now(),
                'scheduled_at' => null,
                'created_by' => $adminId,
            ],
        ];

        DB::table('notifications')->insert($templates);
    }
}
