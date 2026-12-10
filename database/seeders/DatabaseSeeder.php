<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(PermissionSeeder::class);
        $this->call(UserSeeder::class);
        $this->call(RoleSeeder::class);
        $this->call(EduShareSeeder::class);
        $this->call(LandingCmsSeeder::class);

        SystemSetting::firstOrCreate([], [
            'system_title'         => 'EduShare',
            'system_short_title'   => 'ES',
            'logo'                 => 'uploads/systems/logo/edushare-logo.png',
            'minilogo'             => 'uploads/systems/favicon/favico.png',
            'favicon'              => 'uploads/systems/favicon/favico.png',
            'company_name'         => 'EduShare',
            'tag_line'             => 'Academic Resource Platform',
            'phone_code'           => '+1',
            'phone_number'         => '1234567890',
            'whatsapp'             => '1234567890',
            'email'                => 'info@edushare.edu',
            'time_zone'            => 'UTC',
            'language'             => 'en',
            'admin_title'          => 'EduShare',
            'admin_short_title'    => 'ES',
            'admin_logo'           => 'uploads/systems/logo/edushare-logo.png',
            'admin_mini_logo'      => 'uploads/systems/favicon/favico.png',
            'admin_favicon'        => 'uploads/systems/favicon/favico.png',
            'copyright_text'       => '© ' . date('Y') . ' EduShare. All rights reserved.',
            'admin_copyright_text' => '© ' . date('Y') . ' EduShare. All rights reserved.',
        ]);
    }
}
