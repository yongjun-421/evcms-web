<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Admin::create([
            'full_name' => 'Root User',
            'email'     => 'root@example.com',
            'password'  => 'password', 
            'role'      => 'root',
            'status'    => 'active',
            'avatar_url' => 'avatars/root.jpg',
        ]);

        Admin::create([
            'full_name' => 'Super Admin User',
            'email'     => 'superadmin@example.com',
            'password'  => 'password',
            'role'      => 'super_admin',
            'status'    => 'active',
            'avatar_url' => 'avatars/sp_admin.jpg',
        ]);

        Admin::create([
            'full_name' => 'Super Admin User 1',
            'email'     => 'superadmin1@example.com',
            'password'  => 'password',
            'role'      => 'super_admin',
            'status'    => 'active',
            'avatar_url' => 'avatars/sp_admin1.jpg',
        ]);

        Admin::create([
            'full_name' => 'Super Admin User 2',
            'email'     => 'superadmin2@example.com',
            'password'  => 'password',
            'role'      => 'super_admin',
            'status'    => 'active',
            'avatar_url' => 'avatars/sp_admin2.jpg',
        ]);

        Admin::create([
            'full_name' => 'Super Admin User 3',
            'email'     => 'superadmin3@example.com',
            'password'  => 'password',
            'role'      => 'super_admin',
            'status'    => 'active',
            'avatar_url' => 'avatars/sp_admin3.jpg',
        ]);


        Admin::create([
            'full_name' => 'White Labelling Admin User',
            'email'     => 'wladmin@example.com',
            'password'  => 'password',
            'role'      => 'wl_admin',
            'status'    => 'active',
            'avatar_url' => 'avatars/wl_admin.jpg',
        ]);

        Admin::create([
            'full_name' => 'White Labelling Admin User 1',
            'email'     => 'wladmin1@example.com',
            'password'  => 'password',
            'role'      => 'wl_admin',
            'status'    => 'active',
            'avatar_url' => 'avatars/wl_admin1.jpg',
        ]);


        Admin::create([
            'full_name' => 'White Labelling Admin User 2',
            'email'     => 'wladmin2@example.com',
            'password'  => 'password',
            'role'      => 'wl_admin',
            'status'    => 'active',
            'avatar_url' => 'avatars/wl_admin2.jpg',
        ]);


        Admin::create([
            'full_name' => 'White Labelling Admin User 3',
            'email'     => 'wladmin3@example.com',
            'password'  => 'password',
            'role'      => 'wl_admin',
            'status'    => 'active',
            'avatar_url' => 'avatars/wl_admin3.jpg',
        ]);
    }
}
