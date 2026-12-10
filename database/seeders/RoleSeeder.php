<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create roles matching user_type ENUM
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'faculty']);
        Role::firstOrCreate(['name' => 'student']);
        Role::firstOrCreate(['name' => 'user']);

        // Assign all permissions to admin role (if permissions seeded elsewhere)
        $adminRole = Role::where('name', 'admin')->first();
        if ($adminRole && Permission::count() > 0) {
            $adminRole->syncPermissions(Permission::all());
        }

        // Assign roles to users (after UserSeeder)
        $adminUser = User::where('email', 'admin@admin.com')->first();
        if ($adminUser) {
            $adminUser->syncRoles(['admin']);
        }

        $vipUser = User::where('email', 'vip@vip.com')->first();
        if ($vipUser) {
            $vipUser->syncRoles(['vip']);
        }

        $user = User::where('email', 'user@user.com')->first();
        if ($user) {
            $user->syncRoles(['user']);
        }
    }
}