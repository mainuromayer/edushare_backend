<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Admin User
        User::updateOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'avatar' => 'https://static.vecteezy.com/system/resources/previews/048/926/084/non_2x/silver-membership-icon-default-avatar-profile-icon-membership-icon-social-media-user-image-illustration-vector.jpg',
                'name' => 'Admin',
                'user_type' => 'admin',
                'phone' => '+12025550123',
                'email_verified_at' => now(),
                'password' => Hash::make('12345678'),
                'is_admin' => true,
                'status' => 'active',
            ]
        );

        // User
        User::updateOrCreate(
            ['email' => 'user@user.com'],
            [
                'avatar' => 'https://static.vecteezy.com/system/resources/previews/048/926/084/non_2x/silver-membership-icon-default-avatar-profile-icon-membership-icon-social-media-user-image-illustration-vector.jpg',
                'name' => 'User',
                'user_type' => 'user',
                'phone' => '+12025550124',
                'email_verified_at' => now(),
                'password' => Hash::make('12345678'),
                'status' => 'active',
            ]
        );
    }
}





