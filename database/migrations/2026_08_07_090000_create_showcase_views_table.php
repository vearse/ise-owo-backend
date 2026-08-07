<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('showcase_views', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('showcase_video_id')->constrained('showcase_videos')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('session_key', 64)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->boolean('completed')->default(false);
            $table->unsignedInteger('watch_ms')->default(0);
            $table->timestamps();

            $table->unique(['showcase_video_id', 'user_id']);
            $table->index(['showcase_video_id', 'session_key']);
            $table->index(['started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('showcase_views');
    }
};
