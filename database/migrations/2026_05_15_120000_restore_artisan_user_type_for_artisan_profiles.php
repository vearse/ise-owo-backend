<?php

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Historically switching to customer mode set accounts to {@see UserType::User},
 * dropping eligibility for artisan dispatch/notifications despite an {@see ArtisanProfile}.
 * Repair rows that still hold a profile reference.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('artisan_profiles')) {
            return;
        }

        User::query()
            ->where('user_type', UserType::User->value)
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('artisan_profiles')
                    ->whereColumn('artisan_profiles.user_id', 'users.id');
            })
            ->update(['user_type' => UserType::Artisan->value]);
    }

    public function down(): void
    {
        // Irreversible: we cannot distinguish intentional customers from repaired rows.
    }
};
