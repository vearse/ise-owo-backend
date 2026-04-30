<?php

namespace Database\Seeders;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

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
