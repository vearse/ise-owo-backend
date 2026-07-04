<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_plans', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('original_job_id')->constrained('jobs')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('preferred_artisan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('country_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('state_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lga_id')->nullable()->constrained()->nullOnDelete();
            $table->string('area')->nullable();
            $table->text('street_address')->nullable();
            $table->foreignId('user_location_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('agreed_price', 12, 2);
            $table->string('frequency', 32);
            $table->json('days_of_week')->nullable();
            $table->unsignedTinyInteger('day_of_month')->nullable();
            $table->time('preferred_time');
            $table->unsignedTinyInteger('remind_before_days')->default(2);
            $table->boolean('auto_confirm')->default(false);
            $table->boolean('allow_artisan_replacement')->default(true);
            $table->boolean('auto_payment')->default(false);
            $table->string('billing_frequency', 32)->default('per_occurrence');
            $table->date('next_billing_date')->nullable();
            $table->decimal('billing_amount', 12, 2)->nullable();
            $table->string('status', 32)->default('active');
            $table->unsignedInteger('total_occurrences')->default(0);
            $table->date('anchor_date');
            $table->date('next_occurrence_date')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'status']);
            $table->index(['status', 'next_occurrence_date']);
        });

        Schema::create('recurring_billing_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recurring_plan_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('total_amount', 12, 2);
            $table->decimal('booking_fee', 12, 2)->default(0);
            $table->string('payment_status', 32)->default('pending');
            $table->string('paystack_reference')->nullable();
            $table->timestamps();

            $table->index(['recurring_plan_id', 'period_start']);
        });

        Schema::create('recurring_occurrences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recurring_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('billing_period_id')->nullable()->constrained('recurring_billing_periods')->nullOnDelete();
            $table->foreignId('job_id')->nullable()->constrained()->nullOnDelete();
            $table->date('scheduled_for');
            $table->string('status', 32)->default('pending_confirmation');
            $table->timestamp('notification_sent_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->boolean('auto_confirmed')->default(false);
            $table->timestamps();

            $table->unique(['recurring_plan_id', 'scheduled_for']);
            $table->index(['status', 'scheduled_for']);
        });

        Schema::table('jobs', function (Blueprint $table) {
            $table->foreignId('recurring_plan_id')->nullable()->after('customer_bundle_id')->constrained()->nullOnDelete();
            $table->boolean('wants_recurring')->default(false)->after('recurring_plan_id');
        });
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recurring_plan_id');
            $table->dropColumn('wants_recurring');
        });

        Schema::dropIfExists('recurring_occurrences');
        Schema::dropIfExists('recurring_billing_periods');
        Schema::dropIfExists('recurring_plans');
    }
};
