<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table) {
            $table->timestamp('verification_submitted_at')->nullable()->after('profile_status');
            $table->timestamp('verification_review_started_at')->nullable()->after('verification_submitted_at');
            $table->timestamp('verification_reviewed_at')->nullable()->after('verification_review_started_at');
            $table->string('verification_last_action', 32)->nullable()->after('verification_reviewed_at');
            $table->text('verification_admin_notes_internal')->nullable()->after('verification_last_action');
            $table->unsignedTinyInteger('completeness_score')->nullable()->after('verification_admin_notes_internal');
        });
    }

    public function down(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'verification_submitted_at',
                'verification_review_started_at',
                'verification_reviewed_at',
                'verification_last_action',
                'verification_admin_notes_internal',
                'completeness_score',
            ]);
        });
    }
};
