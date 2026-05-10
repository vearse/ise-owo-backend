<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artisan_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('preferred_service_id')->nullable()->constrained('service_categories')->nullOnDelete();

            $table->text('bio')->nullable();
            $table->unsignedTinyInteger('years_experience')->default(0);

            $table->string('whatsapp_number', 20)->nullable();
            $table->boolean('whatsapp_verified')->default(false);

            $table->foreignId('base_state_id')->nullable()->constrained('states');
            $table->foreignId('base_lga_id')->nullable()->constrained('lgas');
            $table->json('coverage_lga_ids')->nullable();

            $table->enum('profile_status', [
                'incomplete', 'pending_review', 'approved', 'rejected', 'suspended',
            ])->default('incomplete');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();

            $table->boolean('is_available')->default(true);

            $table->decimal('average_rating', 3, 2)->default(0.00);
            $table->unsignedInteger('total_jobs')->default(0);
            $table->unsignedInteger('total_reviews')->default(0);

            $table->enum('tier', ['starter', 'trusted', 'pro', 'elite'])->default('starter');

            $table->timestamps();

            $table->index(['profile_status', 'is_available']);
            $table->index('base_lga_id');
            $table->index('preferred_service_id');
            $table->index('tier');
        });

        Schema::create('artisan_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artisan_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_category_id')->constrained()->cascadeOnDelete();

            $table->enum('price_type', ['hourly', 'fixed', 'negotiable'])->default('negotiable');
            $table->decimal('price_amount', 10, 2)->nullable();
            $table->unsignedTinyInteger('years_experience')->default(0);
            $table->text('description')->nullable();

            $table->decimal('service_rating', 3, 2)->default(0.00);
            $table->unsignedInteger('service_jobs_count')->default(0);

            $table->enum('status', ['active', 'paused'])->default('active');

            $table->timestamps();

            $table->unique(['artisan_profile_id', 'service_category_id']);
            $table->index(['service_category_id', 'status']);
            $table->index(['artisan_profile_id', 'status']);
        });

        Schema::create('artisan_certifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artisan_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_category_id')->nullable()->constrained()->nullOnDelete();

            $table->string('title');
            $table->string('issuing_body')->nullable();
            $table->date('issued_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->string('file_url');
            $table->string('file_type', 10);

            $table->enum('verification_status', ['unverified', 'verified', 'rejected'])->default('unverified');
            $table->text('rejection_reason')->nullable();
            $table->boolean('is_visible')->default(true);

            $table->timestamps();

            $table->index(['artisan_profile_id', 'service_category_id'], 'artisan_certs_profile_cat_idx');
        });

        Schema::create('artisan_portfolio_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artisan_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_category_id')->nullable()->constrained()->nullOnDelete();

            $table->string('photo_url');
            $table->string('caption', 150)->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);

            $table->timestamps();

            $table->index(['artisan_profile_id', 'service_category_id'], 'artisan_portfolio_profile_cat_idx');
        });

        Schema::create('artisan_availability', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artisan_profile_id')->constrained()->cascadeOnDelete();

            $table->unsignedTinyInteger('day_of_week');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_available')->default(true);

            $table->timestamps();

            $table->unique(['artisan_profile_id', 'day_of_week']);
        });

        Schema::create('artisan_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artisan_profile_id')->unique()->constrained()->cascadeOnDelete();

            $table->string('bank_name');
            $table->string('bank_code', 10)->nullable();
            $table->string('account_number', 10);
            $table->string('account_name');

            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();

            $table->timestamps();
        });

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('artisan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('service_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->foreignId('service_package_id')->nullable()->constrained('service_packages')->nullOnDelete();

            $table->string('title');
            $table->text('description')->nullable();

            $table->foreignId('country_id')->nullable()->constrained();
            $table->foreignId('state_id')->nullable()->constrained();
            $table->foreignId('lga_id')->nullable()->constrained();
            $table->string('area')->nullable();
            $table->text('street_address')->nullable();

            $table->foreignId('user_location_id')->nullable()->constrained('user_locations')->nullOnDelete();

            $table->date('scheduled_date')->nullable();
            $table->time('scheduled_time')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('rescheduled_at')->nullable();
            $table->timestamp('follow_up_at')->nullable();

            $table->enum('publication_status', ['draft', 'published'])->default('draft');
            $table->enum('assignment_mode', ['broadcast', 'direct'])->default('broadcast');
            $table->foreignId('target_artisan_id')->nullable()->constrained('users')->nullOnDelete();

            $table->enum('status', [
                'pending', 'dispatching', 'accepted', 'in_progress', 'completed', 'cancelled', 'disputed',
            ])->default('pending');

            $table->enum('price_type', ['hourly', 'fixed', 'negotiable'])->default('negotiable');
            $table->decimal('suggested_price', 10, 2)->nullable();
            $table->decimal('offered_price', 10, 2)->nullable();
            $table->decimal('agreed_price', 10, 2)->nullable();
            $table->decimal('duration_hours', 4, 2)->nullable();

            $table->text('cancellation_reason')->nullable();
            $table->string('cancellation_reason_code', 64)->nullable();
            $table->text('cancellation_note')->nullable();
            $table->enum('cancellation_party', ['customer', 'artisan', 'system', 'admin'])->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'scheduled_date']);
            $table->index(['publication_status', 'customer_id']);
            $table->index(['customer_id', 'status']);
            $table->index(['artisan_id', 'status']);
            $table->index(['lga_id', 'service_category_id', 'status'], 'jobs_lga_cat_status_idx');
            $table->index('service_category_id');
            $table->index('service_id');
        });

        Schema::create('job_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->string('disk', 32)->default('public');
            $table->string('path', 512);
            $table->string('mime', 128)->nullable();
            $table->unsignedInteger('size')->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['job_id', 'sort_order']);
        });

        Schema::create('job_dispatches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->foreignId('artisan_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['sent', 'accepted', 'rejected', 'expired', 'cancelled'])->default('sent');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->unique(['job_id', 'artisan_id']);
            $table->index(['artisan_id', 'status']);
            $table->index(['job_id', 'status']);
        });

        Schema::create('job_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->string('event', 64);
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32)->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['job_id', 'created_at']);
        });

        Schema::create('artisan_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artisan_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();

            $table->decimal('gross_amount', 12, 2);
            $table->decimal('platform_fee', 12, 2);
            $table->decimal('net_amount', 12, 2);
            $table->enum('status', ['pending', 'available', 'paid_out'])->default('pending');
            $table->timestamp('available_at')->nullable();
            $table->timestamp('paid_out_at')->nullable();

            $table->timestamps();

            $table->index(['artisan_profile_id', 'status']);
        });

        Schema::create('job_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->unique()->constrained('jobs')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('artisan_profile_id')->constrained('artisan_profiles')->cascadeOnDelete();
            $table->foreignId('artisan_service_id')->nullable()->constrained('artisan_services')->nullOnDelete();
            $table->foreignId('service_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_id')->constrained('services');

            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->text('artisan_response')->nullable();
            $table->timestamp('artisan_responded_at')->nullable();
            $table->boolean('is_published')->default(true);

            $table->timestamps();

            $table->index(['artisan_profile_id', 'service_category_id'], 'job_reviews_profile_cat_idx');
            $table->index('artisan_service_id', 'job_reviews_artisan_svc_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_reviews');
        Schema::dropIfExists('artisan_earnings');
        Schema::dropIfExists('job_events');
        Schema::dropIfExists('job_dispatches');
        Schema::dropIfExists('job_media');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('artisan_bank_accounts');
        Schema::dropIfExists('artisan_availability');
        Schema::dropIfExists('artisan_portfolio_photos');
        Schema::dropIfExists('artisan_certifications');
        Schema::dropIfExists('artisan_services');
        Schema::dropIfExists('artisan_profiles');
    }
};
