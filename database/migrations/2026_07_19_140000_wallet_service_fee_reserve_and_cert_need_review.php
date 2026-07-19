<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wallets', function (Blueprint $table): void {
            $table->unsignedBigInteger('service_fee_reserved_kobo')->default(0)->after('escrow_kobo');
        });

        Schema::table('artisan_certifications', function (Blueprint $table): void {
            $table->string('admin_review_note', 80)->nullable()->after('rejection_reason');
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE artisan_certifications MODIFY verification_status ENUM('unverified', 'verified', 'rejected', 'need_review') NOT NULL DEFAULT 'unverified'"
            );
        }
    }

    public function down(): void
    {
        Schema::table('wallets', function (Blueprint $table): void {
            $table->dropColumn('service_fee_reserved_kobo');
        });

        Schema::table('artisan_certifications', function (Blueprint $table): void {
            $table->dropColumn('admin_review_note');
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE artisan_certifications MODIFY verification_status ENUM('unverified', 'verified', 'rejected') NOT NULL DEFAULT 'unverified'"
            );
        }
    }
};
