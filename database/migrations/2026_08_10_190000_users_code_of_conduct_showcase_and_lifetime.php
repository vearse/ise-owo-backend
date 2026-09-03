<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedTinyInteger('code_of_conduct_showcase_accept_count')
                ->default(0)
                ->after('code_of_conduct_artisan_contact_accepted_at');
            $table->timestamp('code_of_conduct_showcase_accepted_at')
                ->nullable()
                ->after('code_of_conduct_showcase_accept_count');
        });

        DB::table('app_settings')->updateOrInsert(
            ['key' => 'showcase_lifetime_hours'],
            [
                'value' => '72',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'code_of_conduct_showcase_accept_count',
                'code_of_conduct_showcase_accepted_at',
            ]);
        });

        DB::table('app_settings')->where('key', 'showcase_lifetime_hours')->delete();
    }
};
