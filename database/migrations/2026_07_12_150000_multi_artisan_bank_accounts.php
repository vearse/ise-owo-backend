<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artisan_bank_accounts', function (Blueprint $table): void {
            // MySQL uses the unique index for the FK — drop FK first, then unique, then re-add FK.
            $table->dropForeign(['artisan_profile_id']);
            $table->dropUnique(['artisan_profile_id']);
            $table->string('label')->nullable()->after('artisan_profile_id');
            $table->boolean('is_default')->default(false)->after('label');
            $table->foreign('artisan_profile_id', 'aba_artisan_profile_fk')
                ->references('id')->on('artisan_profiles')->cascadeOnDelete();
            $table->index(['artisan_profile_id', 'is_default'], 'aba_profile_default_idx');
        });
    }

    public function down(): void
    {
        Schema::table('artisan_bank_accounts', function (Blueprint $table): void {
            $table->dropForeign('aba_artisan_profile_fk');
            $table->dropIndex('aba_profile_default_idx');
            $table->dropColumn(['label', 'is_default']);
            $table->unique('artisan_profile_id');
            $table->foreign('artisan_profile_id', 'aba_artisan_profile_fk')
                ->references('id')->on('artisan_profiles')->cascadeOnDelete();
        });
    }
};
