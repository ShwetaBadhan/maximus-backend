<?php

namespace Database\Seeders;

use App\Enums\UserType;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $allPermissions = PermissionCatalog::all();

        foreach ($allPermissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $superAdmin = Role::findOrCreate('Super Admin', 'web');
        $recruitmentAdmin = Role::findOrCreate('Recruitment Admin', 'web');
        $contentAdmin = Role::findOrCreate('Content Admin', 'web');

        $superAdmin->syncPermissions($allPermissions);

        $recruitmentAdmin->syncPermissions([
            'dashboard.view',
            'companies.view',
            'companies.create',
            'companies.edit',
            'companies.delete',
            'jobs.view',
            'jobs.create',
            'jobs.edit',
            'jobs.delete',
            'jobs.publish',
            'jobs.close',
            'jobs.manage',
            'candidates.view',
            'candidates.create',
            'candidates.edit',
            'candidates.delete',
            'candidates.import',
            'candidates.export',
            'candidates.download_cv',
            'candidates.notes',
            'candidates.manage',
            'applications.view',
            'applications.create',
            'applications.edit',
            'applications.delete',
            'applications.shortlist',
            'applications.reject',
            'applications.export',
            'applications.manage',
            'interviews.view',
            'interviews.create',
            'interviews.edit',
            'interviews.delete',
            'interviews.bulk',
            'interviews.import',
            'interviews.manage',
            'communications.view',
            'communications.send',
            'email_logs.view',
            'email_logs.send',
            'email_templates.view',
            'email_templates.create',
            'email_templates.edit',
            'email_templates.delete',
            'email_templates.manage',
            'reports.view',
            'reports.export',
            'cms.view',
        ]);

        $contentAdmin->syncPermissions([
            'dashboard.view',
            'jobs.view',
            'cms.view',
            'cms.create',
            'cms.edit',
            'cms.delete',
            'cms.manage',
            'reports.view',
            'email_templates.view',
            'email_templates.edit',
            'email_templates.manage',
        ]);

        $admin = User::firstOrCreate(
            ['email' => config('maximus.super_admin.email')],
            [
                'name' => config('maximus.super_admin.name'),
                'password' => Hash::make(config('maximus.super_admin.password')),
                'user_type' => UserType::Admin,
                'email_verified_at' => now(),
            ]
        );

        $admin->forceFill([
            'user_type' => UserType::Admin,
            'email_verified_at' => $admin->email_verified_at ?? now(),
            'account_status' => 'active',
        ])->save();

        $admin->syncRoles([$superAdmin]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
