<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name', 120)->nullable()->after('name');
            $table->string('middle_name', 120)->nullable()->after('first_name');
            $table->string('last_name', 120)->nullable()->after('middle_name');
        });

        User::withoutEvents(function (): void {
            User::query()->whereNull('first_name')->orderBy('id')->each(function (User $user): void {
                $name = trim((string) $user->name);
                $parts = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $first = $parts[0] ?? $name;
                $rest = array_slice($parts, 1);
                $last = implode(' ', $rest);
                if ($name === '') {
                    $user->forceFill([
                        'first_name' => 'User',
                        'last_name' => '',
                    ])->saveQuietly();
                } else {
                    $user->forceFill([
                        'first_name' => $first,
                        'last_name' => $last,
                    ])->saveQuietly();
                }
            });
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['first_name', 'middle_name', 'last_name']);
        });
    }
};
