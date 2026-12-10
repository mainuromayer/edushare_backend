<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Remove unrelated starter boilerplate permissions if present
        $legacyPermissions = [
            'setting menu',
            'portal menu',
            'create portal',
            'edit portal',
            'delete portal',
            'qrCode menu',
            'create qrCode',
            'productCategory menu',
            'create productCategory',
            'edit productCategory',
            'delete productCategory',
            'product menu',
            'create product',
            'edit product',
            'delete product',
            'store menu',
            'create store',
            'edit store',
            'delete store',
            'influencer menu',
            'influencerVideo menu',
            'create influencerVideo',
            'edit influencerVideo',
            'delete influencerVideo',
            'tag menu',
            'create avdetisement menu',
            'likeVideo menu',
            'delete likeVideo',
            'avdetisement profile',
            'create avdetisement',
        ];
        Permission::whereIn('name', $legacyPermissions)->delete();

        $modules = [
            'Dashboard Overview' => [
                'view overview',
                'view analytics',
            ],
            'Faculty Verification' => [
                'view verification',
                'approve faculty',
                'reject faculty',
            ],
            'Users Management' => [
                'view users',
                'create user',
                'edit user',
                'delete user',
                'toggle user status',
                'assign user role',
            ],
            'Academic Resources' => [
                'view resources',
                'edit resource',
                'toggle resource visibility',
                'delete resource',
            ],
            'Departments & Courses' => [
                'view catalog',
                'create department',
                'edit department',
                'delete department',
                'create course',
                'edit course',
                'delete course',
            ],
            'Content Reports' => [
                'view reports',
                'resolve reports',
            ],
            'Audit Logs' => [
                'view audit logs',
            ],
            'Landing Page CMS' => [
                'manage cms hero',
                'manage cms carousel',
                'manage cms how it works',
                'manage cms banner & footer',
            ],
            'Roles & Permissions' => [
                'view roles',
                'create role',
                'edit role',
                'delete role',
                'view permissions',
                'create permission',
                'edit permission',
                'delete permission',
            ],
            'System Settings' => [
                'manage system settings',
                'manage admin settings',
                'manage mail settings',
                'manage faq',
                'manage dynamic pages',
            ],
        ];

        foreach ($modules as $module => $perms) {
            foreach ($perms as $name) {
                Permission::updateOrCreate(
                    ['name' => $name, 'guard_name' => 'web'],
                    ['module' => $module]
                );
            }
        }

        // Sync all permissions to admin role
        $adminRole = Role::where('name', 'admin')->first();
        if ($adminRole) {
            $adminRole->syncPermissions(Permission::all());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
