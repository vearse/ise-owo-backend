<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('available_kobo')->default(0);
            $table->unsignedBigInteger('escrow_kobo')->default(0);
            $table->char('currency', 3)->default('NGN');
            $table->string('status', 32)->default('active');
            $table->timestamps();
        });

        Schema::create('wallet_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('wallet_id')->constrained()->cascadeOnDelete();
            $table->string('type', 64);
            $table->string('direction', 16);
            $table->unsignedBigInteger('amount_kobo');
            $table->unsignedBigInteger('available_after_kobo');
            $table->unsignedBigInteger('escrow_after_kobo');
            $table->nullableMorphs('reference');
            $table->string('idempotency_key', 128)->nullable()->unique();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['wallet_id', 'created_at']);
            $table->index(['wallet_id', 'type']);
        });

        Schema::create('payment_gateway_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('wallet_id')->constrained()->cascadeOnDelete();
            $table->string('driver', 32)->default('paystack');
            $table->string('purpose', 32);
            $table->string('reference', 128)->unique();
            $table->string('external_reference', 128)->nullable()->index();
            $table->unsignedBigInteger('amount_kobo');
            $table->string('status', 32)->default('pending');
            $table->string('authorization_url', 512)->nullable();
            $table->string('payload_hash', 64)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('job_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('job_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('customer_wallet_id')->nullable()->constrained('wallets')->nullOnDelete();
            $table->string('payment_method', 16)->nullable();
            $table->string('escrow_status', 32)->default('unpaid');
            $table->unsignedBigInteger('service_amount_kobo')->default(0);
            $table->unsignedBigInteger('booking_fee_kobo')->default(0);
            $table->unsignedBigInteger('deposit_kobo')->default(0);
            $table->unsignedBigInteger('deposit_held_kobo')->default(0);
            $table->unsignedBigInteger('captured_kobo')->default(0);
            $table->unsignedBigInteger('platform_fee_kobo')->default(0);
            $table->decimal('booking_fee_percent', 5, 2)->default(0);
            $table->decimal('deposit_percent', 5, 2)->default(0);
            $table->decimal('platform_fee_percent', 5, 2)->default(0);
            $table->string('fee_config_version', 32)->nullable();
            $table->timestamp('held_at')->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
        });

        Schema::create('escrow_holds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->constrained()->cascadeOnDelete();
            $table->string('hold_type', 32);
            $table->unsignedBigInteger('amount_kobo');
            $table->string('status', 32)->default('active');
            $table->timestamp('release_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['job_id', 'status']);
        });

        Schema::create('payment_receipts', function (Blueprint $table): void {
            $table->id();
            $table->string('receipt_number', 32)->unique();
            $table->foreignId('job_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('wallet_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('wallet_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->json('line_items');
            $table->unsignedBigInteger('total_kobo');
            $table->string('payment_method', 32)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_receipts');
        Schema::dropIfExists('escrow_holds');
        Schema::dropIfExists('job_payments');
        Schema::dropIfExists('payment_gateway_transactions');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallets');
    }
};
