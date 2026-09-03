<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs', function (Blueprint $table): void {
            $table->foreignId('attribution_showcase_video_id')
                ->nullable()
                ->after('target_artisan_id')
                ->constrained('showcase_videos')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('attribution_showcase_video_id');
        });
    }
};
