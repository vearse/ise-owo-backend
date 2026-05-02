<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserType;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * Seeds a legacy {@see UserType::Admin} user for Sanctum API routes guarded by
 * {@see EnsureUserIsAdmin} (middleware alias `admin`).
 * The browser admin panel uses {@see Admin} with the `admin` session guard instead.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::query()->firstOrCreate(
            ['name' => 'admin', 'guard_name' => 'web']
        );

        $user = User::query()->updateOrCreate(
            ['phone' => '+2348000000001'],
            [
                'name' => 'Platform Admin',
                'email' => 'admin@iseowo.test',
                'password' => 'password',
                'user_type' => UserType::Admin,
                'is_phone_verified' => true,
                'is_active' => true,
            ]
        );

        if (! $user->hasRole($role)) {
            $user->assignRole($role);
        }
    }
}
