<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payout_requests', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('artisan_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount_kobo');
            $table->unsignedBigInteger('fee_kobo')->default(0);
            $table->unsignedBigInteger('net_kobo');
            $table->string('speed', 16)->default('instant');
            $table->timestamp('scheduled_for')->nullable();
            $table->string('status', 32)->default('queued');
            $table->json('bank_snapshot')->nullable();
            $table->text('failure_reason')->nullable();
            $table->foreignId('admin_actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->string('idempotency_key', 128)->nullable()->unique();
            $table->boolean('requires_review')->default(false);
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['artisan_profile_id', 'created_at']);
        });

        Schema::create('payment_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('action', 64);
            $table->nullableMorphs('subject');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('payload')->nullable();
            $table->string('payload_hash', 64)->nullable();
            $table->timestamps();

            $table->index(['action', 'created_at']);
        });

        Schema::create('fraud_flags', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 128);
            $table->unsignedBigInteger('amount_kobo')->default(0);
            $table->string('status', 32)->default('open');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('driver', 32)->default('paystack');
            $table->string('event_id', 128);
            $table->string('event_name', 64);
            $table->string('payload_hash', 64);
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['driver', 'event_id']);
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE wallets ADD CONSTRAINT wallets_available_kobo_non_negative CHECK (available_kobo >= 0)');
            DB::statement('ALTER TABLE wallets ADD CONSTRAINT wallets_escrow_kobo_non_negative CHECK (escrow_kobo >= 0)');
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE wallets DROP CHECK wallets_available_kobo_non_negative');
            DB::statement('ALTER TABLE wallets DROP CHECK wallets_escrow_kobo_non_negative');
        }

        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('fraud_flags');
        Schema::dropIfExists('payment_audit_logs');
        Schema::dropIfExists('payout_requests');
    }
};
