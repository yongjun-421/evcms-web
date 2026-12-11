<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class ReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $comments = [
            "Fast charging and easy access.",
            "Good location but parking was crowded.",
            "Average speed, acceptable for top-up.",
            "Charger disconnected twice.",
            "Smooth experience overall.",
            "Clean area and convenient.",
            "Super fast and stable.",
            "Charging speed fluctuated.",
            "Long queue during peak hours.",
            "Charger offline upon arrival.",
            "Reliable and fast.",
            "Great spot, very convenient.",
            "Payment went smoothly.",
            "Could improve parking space.",
            "Charger maintenance needed.",
            "Excellent service and location.",
            "Quick top-up while shopping.",
            "Area feels safe at night.",
            "Slow during peak times.",
            "Very efficient station.",
        ];

        $data = [];

        for ($i = 0; $i < 50; $i++) {
            $data[] = [
                'member_id'  => rand(1, 20),
                'station_id' => rand(1, 4),
                'rating'     => rand(1, 5),
                'comment'    => $comments[array_rand($comments)],
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::table('reviews')->insert($data);
    }
}
