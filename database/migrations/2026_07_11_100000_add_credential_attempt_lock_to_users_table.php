<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedTinyInteger('pin_failed_attempts')->default(0)->after('require_pin_for_sensitive_actions');
            $table->timestamp('pin_locked_at')->nullable()->after('pin_failed_attempts');
            $table->unsignedTinyInteger('password_failed_attempts')->default(0)->after('pin_locked_at');
            $table->timestamp('password_locked_at')->nullable()->after('password_failed_attempts');
            $table->string('pin_reset_otp', 10)->nullable()->after('password_locked_at');
            $table->timestamp('pin_reset_otp_expires_at')->nullable()->after('pin_reset_otp');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'pin_failed_attempts',
                'pin_locked_at',
                'password_failed_attempts',
                'password_locked_at',
                'pin_reset_otp',
                'pin_reset_otp_expires_at',
            ]);
        });
    }
};
