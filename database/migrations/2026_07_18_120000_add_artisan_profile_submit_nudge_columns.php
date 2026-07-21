<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table): void {
            $table->unsignedTinyInteger('profile_submit_nudge_count')->default(0)->after('completeness_score');
            $table->timestamp('last_profile_submit_nudge_at')->nullable()->after('profile_submit_nudge_count');
        });
    }

    public function down(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table): void {
            $table->dropColumn([
                'profile_submit_nudge_count',
                'last_profile_submit_nudge_at',
            ]);
        });
    }
};
