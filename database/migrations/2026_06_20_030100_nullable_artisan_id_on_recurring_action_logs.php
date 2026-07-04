<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('recurring_artisan_unavailability_logs')) {
            return;
        }

        Schema::table('recurring_artisan_unavailability_logs', function (Blueprint $table) {
            $table->foreignId('artisan_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('recurring_artisan_unavailability_logs')) {
            return;
        }

        Schema::table('recurring_artisan_unavailability_logs', function (Blueprint $table) {
            $table->foreignId('artisan_id')->nullable(false)->change();
        });
    }
};
