<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    private const GUARD = 'admin';

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissionNames = array_values(array_unique($this->allPermissionNames()));

        foreach ($permissionNames as $name) {
            Permission::query()->firstOrCreate([
                'name' => $name,
                'guard_name' => self::GUARD,
            ]);
        }

        $superPermissions = Permission::query()->where('guard_name', self::GUARD)->pluck('name')->all();

        $roleMatrix = [
            'super_admin' => $superPermissions,
            'operations_admin' => [
                'users.view', 'users.suspend',
                'artisans.view', 'artisans.suspend', 'artisans.reassign', 'artisans.update',
                'services.view', 'services.categories.view', 'services.update', 'services.create',
                'jobs.view', 'jobs.override', 'jobs.dispatch',
                'collections.view', 'collections.manage',
                'support.tickets.view', 'support.suggestions.view',
                'reports.view', 'reports.export',
            ],
            'verification_admin' => [
                'artisans.view', 'artisans.verify', 'artisans.nin_override', 'artisans.certificates',
                'users.view', 'users.flag', 'users.kyc_approve',
                'identity.address_verify',
                'collections.view',
                'reports.verification',
                'activity_logs.view',
            ],
            'support_admin' => [
                'users.view', 'artisans.view',
                'jobs.view',
                'collections.view',
                'jobs.raise_dispute', 'jobs.resolve_dispute',
                'payments.view', 'messages.view', 'messages.send',
                'ratings.view', 'ratings.remove',
                'support.tickets.view', 'support.suggestions.view',
            ],
            'finance_admin' => [
                'payments.view', 'payments.refund', 'payments.payout', 'payments.override',
                'reports.view', 'reports.financial', 'reports.export',
                'artisans.view',
                'collections.view',
            ],
        ];

        foreach ($roleMatrix as $roleName => $perms) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => self::GUARD,
            ]);
            $role->syncPermissions($perms);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->seedDefaultSuperAdmin();
    }

    /**
     * @return list<string>
     */
    private function allPermissionNames(): array
    {
        return [
            'activity_logs.view',
            'announcements.view',
            'announcements.create',
            'announcements.update',
            'announcements.delete',
            'admins.view',
            'admins.create',
            'admins.update',
            'admins.suspend',
            'roles.view',
            'roles.assign',
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'users.suspend',
            'users.flag',
            'users.kyc_approve',
            'artisans.view',
            'artisans.create',
            'artisans.update',
            'artisans.delete',
            'artisans.verify',
            'artisans.suspend',
            'artisans.reassign',
            'artisans.nin_override',
            'artisans.certificates',
            'services.view',
            'services.categories.view',
            'services.create',
            'services.update',
            'services.delete',
            'jobs.view',
            'jobs.override',
            'jobs.dispatch',
            'identity.address_verify',
            'jobs.raise_dispute',
            'jobs.resolve_dispute',
            'payments.view',
            'payments.refund',
            'payments.payout',
            'payments.override',
            'platform_settings.view',
            'platform_settings.update',
            'reports.view',
            'reports.financial',
            'reports.export',
            'reports.verification',
            'messages.view',
            'messages.send',
            'ratings.view',
            'ratings.remove',
            'collections.view',
            'collections.manage',
            'support.suggestions.view',
            'support.tickets.view',
        ];
    }

    private function seedDefaultSuperAdmin(): void
    {
        $plain = (string) Config::get('services.admin.default_password', '');

        if ($plain === '') {
            if (app()->environment('production')) {
                throw new \RuntimeException('ADMIN_DEFAULT_PASSWORD must be set when seeding admins in production.');
            }
            $plain = 'Password@123';
        }

        $admin = Admin::query()->updateOrCreate(
            ['email' => 'admin@iseowoapp.com'],
            [
                'name' => 'Ise Owo Admin',
                'password' => Hash::make($plain),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $admin->syncRoles(['super_admin']);
    }
}
