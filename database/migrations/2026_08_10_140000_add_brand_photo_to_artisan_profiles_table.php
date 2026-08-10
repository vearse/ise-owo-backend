<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table): void {
            $table->string('brand_photo_url', 500)->nullable()->after('brand_name');
            $table->string('avatar_display_preference', 16)->default('live')->after('brand_photo_url');
        });
    }

    public function down(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table): void {
            $table->dropColumn(['brand_photo_url', 'avatar_display_preference']);
        });
    }
};
