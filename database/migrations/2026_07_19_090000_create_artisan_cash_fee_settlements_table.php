<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artisan_cash_fee_settlements', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('artisan_profile_id')->constrained('artisan_profiles')->cascadeOnDelete();
            $table->unsignedInteger('job_count');
            $table->unsignedBigInteger('gross_service_fee_kobo');
            $table->decimal('discount_percent', 5, 2);
            $table->unsignedBigInteger('discount_kobo');
            $table->unsignedBigInteger('payable_kobo');
            $table->string('payment_source', 32); // wallet | paystack
            $table->foreignId('wallet_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->string('paystack_reference')->nullable();
            $table->string('status', 32)->default('pending'); // pending | completed | failed
            $table->string('idempotency_key')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('artisan_cash_fee_settlement_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('settlement_id')->constrained('artisan_cash_fee_settlements')->cascadeOnDelete();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->unsignedBigInteger('service_fee_kobo');
            $table->timestamps();

            $table->unique(['settlement_id', 'job_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('artisan_cash_fee_settlement_items');
        Schema::dropIfExists('artisan_cash_fee_settlements');
    }
};
