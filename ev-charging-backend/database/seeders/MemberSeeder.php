<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Member;
use Carbon\Carbon;

class MemberSeeder extends Seeder
{
    public function run(): void
    {
        Member::create([
            'full_name' => 'John Doe',
            'email' => 'test@gmail.com',
            'phone_no' => '60180281021',
            'password' => bcrypt('password'),
            'refer_code' => 'IS29DN02',
            'status' => 'active',
        ]);

        // Use the factory to bulk-create 49 additional random members
        Member::factory(49)->create();

        Member::create([
            'full_name' => 'Banned User (Demo)',
            'email' => 'banned@gmail.com',
            'phone_no' => '60199999999',
            'password' => bcrypt('password'),
            'refer_code' => 'BAN12345',
            'status' => 'active',
            'banned_until' => Carbon::now()->addDays(7), // Banned for 7 days from now
        ]);
    }
}
