<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_bundles', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('service_collection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('collection_tier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_location_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('status', 32)->default('jobs_created');
            $table->date('event_scheduled_date')->nullable();
            $table->time('event_scheduled_time')->nullable();
            $table->boolean('managed_by_platform')->default(true);
            $table->boolean('enable_customer_tracking')->default(false);
            $table->text('internal_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('customer_bundle_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_bundle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_collection_item_id')->nullable()->constrained('service_collection_items')->nullOnDelete();
            $table->boolean('is_enabled')->default(true);
            $table->unsignedInteger('step_order')->default(1);
            $table->date('scheduled_date')->nullable();
            $table->time('scheduled_time')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('budget_min', 10, 2)->nullable();
            $table->decimal('budget_max', 10, 2)->nullable();
            $table->foreignId('job_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('jobs', function (Blueprint $table) {
            $table->foreignId('customer_bundle_id')->nullable()->after('customer_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_bundle_id');
        });

        Schema::dropIfExists('customer_bundle_items');
        Schema::dropIfExists('customer_bundles');
    }
};
