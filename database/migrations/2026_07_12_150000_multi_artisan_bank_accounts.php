<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artisan_bank_accounts', function (Blueprint $table): void {
            $table->dropUnique(['artisan_profile_id']);
            $table->string('label')->nullable()->after('artisan_profile_id');
            $table->boolean('is_default')->default(false)->after('label');
            $table->index(['artisan_profile_id', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::table('artisan_bank_accounts', function (Blueprint $table): void {
            $table->dropIndex(['artisan_profile_id', 'is_default']);
            $table->dropColumn(['label', 'is_default']);
            $table->unique('artisan_profile_id');
        });
    }
};
