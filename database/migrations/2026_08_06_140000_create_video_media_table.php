<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_media', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('context', 64);
            $table->string('driver', 32);
            $table->string('remote_id')->unique();
            $table->string('playback_url')->nullable();
            $table->string('thumbnail_url')->nullable();
            $table->string('status', 32);
            $table->unsignedBigInteger('bytes')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->json('metadata')->nullable();
            $table->nullableMorphs('subject');
            $table->timestamps();

            $table->index(['uploaded_by', 'context']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_media');
    }
};
