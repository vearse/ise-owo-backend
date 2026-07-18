<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_payments', function (Blueprint $table): void {
            $table->timestamp('cash_service_fee_settled_at')->nullable()->after('released_at');
            $table->foreignId('cash_service_fee_settlement_id')
                ->nullable()
                ->after('cash_service_fee_settled_at')
                ->constrained('artisan_cash_fee_settlements')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('job_payments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('cash_service_fee_settlement_id');
            $table->dropColumn('cash_service_fee_settled_at');
        });
    }
};
