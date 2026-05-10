<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_kyc', function (Blueprint $table): void {
            $table->text('nin_admin_verification_detail')->nullable()->after('nin_failure_reason');
        });
    }

    public function down(): void
    {
        Schema::table('user_kyc', function (Blueprint $table): void {
            $table->dropColumn('nin_admin_verification_detail');
        });
    }
};
