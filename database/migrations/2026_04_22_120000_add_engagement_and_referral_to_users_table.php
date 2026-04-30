<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code', 16)->nullable()->unique()->after('device_token');
            $table->foreignId('referred_by_user_id')->nullable()->after('referral_code')->constrained('users')->nullOnDelete();
            $table->unsignedInteger('referral_signup_count')->default(0)->after('referred_by_user_id');
            $table->timestamp('last_seen_at')->nullable()->after('referral_signup_count');
            $table->timestamp('last_reengagement_notification_at')->nullable()->after('last_seen_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['referred_by_user_id']);
            $table->dropColumn([
                'referral_code',
                'referred_by_user_id',
                'referral_signup_count',
                'last_seen_at',
                'last_reengagement_notification_at',
            ]);
        });
    }
};
