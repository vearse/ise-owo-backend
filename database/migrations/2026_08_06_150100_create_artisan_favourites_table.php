<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artisan_favourites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('artisan_profile_id')->constrained('artisan_profiles')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'artisan_profile_id']);
            $table->index(['artisan_profile_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('artisan_favourites');
    }
};
