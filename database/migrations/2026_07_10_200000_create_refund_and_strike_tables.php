<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refund_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('job_id')->constrained()->cascadeOnDelete();
            $table->string('party', 32);
            $table->string('rule_applied', 64);
            $table->json('amounts');
            $table->string('status', 32)->default('pending');
            $table->json('wallet_transaction_ids')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['job_id', 'status']);
        });

        Schema::create('artisan_strikes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('artisan_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason_code', 64);
            $table->text('description');
            $table->decimal('suspension_hours', 4, 1);
            $table->timestamp('suspended_until');
            $table->string('issued_by_type', 16)->default('system');
            $table->foreignId('issued_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 16)->default('active');
            $table->foreignId('cleared_by_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('cleared_at')->nullable();
            $table->text('clear_reason')->nullable();
            $table->timestamps();

            $table->index(['artisan_profile_id', 'status']);
            $table->index('suspended_until');
        });

        Schema::table('artisan_profiles', function (Blueprint $table): void {
            $table->timestamp('suspended_until')->nullable()->after('is_available');
            $table->unsignedSmallInteger('active_strike_count')->default(0)->after('suspended_until');
        });

        Schema::create('dispute_resolutions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('job_dispute_id')->constrained()->cascadeOnDelete();
            $table->string('outcome', 64);
            $table->unsignedTinyInteger('customer_percent')->default(0);
            $table->unsignedTinyInteger('artisan_percent')->default(0);
            $table->unsignedBigInteger('dispute_fee_kobo')->default(0);
            $table->json('wallet_transaction_ids')->nullable();
            $table->foreignId('resolved_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispute_resolutions');
        Schema::table('artisan_profiles', function (Blueprint $table): void {
            $table->dropColumn(['suspended_until', 'active_strike_count']);
        });
        Schema::dropIfExists('artisan_strikes');
        Schema::dropIfExists('refund_records');
    }
};
