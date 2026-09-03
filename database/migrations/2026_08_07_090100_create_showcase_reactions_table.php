<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('showcase_reactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('showcase_video_id')->constrained('showcase_videos')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 16);
            $table->timestamps();

            $table->unique(['showcase_video_id', 'user_id', 'type']);
            $table->index(['showcase_video_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('showcase_reactions');
    }
};
