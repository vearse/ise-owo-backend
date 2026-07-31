<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pre_booking_inquiries', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('artisan_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->foreignId('service_category_id')->nullable()->constrained('service_categories')->nullOnDelete();
            $table->string('customer_area', 191)->nullable();
            $table->foreignId('customer_lga_id')->nullable()->constrained('lgas')->nullOnDelete();
            $table->string('status', 24)->default('active')->index();
            $table->unsignedTinyInteger('customer_exchange_count')->default(0);
            $table->unsignedTinyInteger('artisan_reply_count')->default(0);
            $table->timestamp('last_activity_at')->nullable()->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('expiry_nudge_sent_at')->nullable();
            $table->foreignId('converted_job_id')->nullable()->constrained('jobs')->nullOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained('conversations')->nullOnDelete();
            $table->timestamps();

            $table->index(['customer_id', 'status', 'last_activity_at'], 'pbi_customer_status_activity');
            $table->index(['artisan_id', 'status', 'last_activity_at'], 'pbi_artisan_status_activity');
            $table->index(['customer_id', 'artisan_id', 'service_id', 'status'], 'pbi_customer_artisan_service_status');
            $table->index(['customer_id', 'artisan_id', 'service_category_id', 'status'], 'pbi_customer_artisan_category_status');
        });

        Schema::create('pre_booking_message_flags', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pre_booking_inquiry_id');
            $table->foreign('pre_booking_inquiry_id', 'pbmf_inquiry_fk')
                ->references('id')->on('pre_booking_inquiries')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->json('reason_codes');
            $table->string('body_hash', 64);
            $table->string('body_snippet', 120)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at'], 'pbmf_user_created_at');
            $table->index(['pre_booking_inquiry_id', 'created_at'], 'pbmf_inquiry_created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pre_booking_message_flags');
        Schema::dropIfExists('pre_booking_inquiries');
    }
};
