<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('showcase_videos', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('artisan_profile_id')->constrained('artisan_profiles')->cascadeOnDelete();
            $table->foreignId('video_media_id')->unique()->constrained('video_media')->cascadeOnDelete();
            $table->foreignId('artisan_service_id')->constrained('artisan_services')->cascadeOnDelete();
            $table->text('caption')->nullable();
            $table->string('location_label', 120)->nullable();
            $table->boolean('is_before_after')->default(false);
            $table->string('status', 32);
            $table->string('visibility', 32)->default('public');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->boolean('originally_showcase')->default(true);
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('unique_viewers_count')->default(0);
            $table->unsignedInteger('completions_count')->default(0);
            $table->unsignedInteger('likes_count')->default(0);
            $table->unsignedInteger('fires_count')->default(0);
            $table->unsignedInteger('bookings_started_count')->default(0);
            $table->unsignedInteger('bookings_completed_count')->default(0);
            $table->timestamp('moderated_at')->nullable();
            $table->foreignId('moderated_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('moderation_reason', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'expires_at']);
            $table->index(['artisan_profile_id', 'status']);
            $table->index(['published_at']);
            $table->index(['views_count']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('showcase_videos');
    }
};
