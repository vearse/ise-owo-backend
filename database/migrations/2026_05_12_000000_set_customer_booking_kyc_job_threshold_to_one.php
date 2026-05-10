<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * After one completed booking, customers must verify (NIN) and complete profile before creating another (default; admin can override).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('app_settings')
            ->where('key', 'customer_booking_kyc_job_threshold')
            ->update(['value' => '1', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('app_settings')
            ->where('key', 'customer_booking_kyc_job_threshold')
            ->update(['value' => '2', 'updated_at' => now()]);
    }
};
