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
            $table->unsignedTinyInteger('code_of_conduct_publish_accept_count')->default(0)->after('last_reengagement_notification_at');
            $table->unsignedTinyInteger('code_of_conduct_artisan_accept_count')->default(0)->after('code_of_conduct_publish_accept_count');
            $table->timestamp('code_of_conduct_publish_accepted_at')->nullable()->after('code_of_conduct_artisan_accept_count');
            $table->timestamp('code_of_conduct_artisan_accepted_at')->nullable()->after('code_of_conduct_publish_accepted_at');
        });

        if (Schema::hasTable('app_settings')) {
            DB::table('app_settings')->updateOrInsert(
                ['key' => 'code_of_conduct_required_acceptances'],
                [
                    'value' => '2',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('app_settings')) {
            DB::table('app_settings')->where('key', 'code_of_conduct_required_acceptances')->delete();
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'code_of_conduct_publish_accept_count',
                'code_of_conduct_artisan_accept_count',
                'code_of_conduct_publish_accepted_at',
                'code_of_conduct_artisan_accepted_at',
            ]);
        });
    }
};
