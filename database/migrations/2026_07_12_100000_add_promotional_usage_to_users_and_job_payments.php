<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedSmallInteger('free_booking_fees_used')->default(0)->after('referral_signup_count');
            $table->unsignedSmallInteger('free_withdrawals_used')->default(0)->after('free_booking_fees_used');
        });

        Schema::table('job_payments', function (Blueprint $table): void {
            $table->boolean('booking_fee_waived')->default(false)->after('booking_fee_kobo');
        });
    }

    public function down(): void
    {
        Schema::table('job_payments', function (Blueprint $table): void {
            $table->dropColumn('booking_fee_waived');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['free_booking_fees_used', 'free_withdrawals_used']);
        });
    }
};
