<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recurring_occurrences', function (Blueprint $table) {
            if (! Schema::hasColumn('recurring_occurrences', 'artisan_marked_complete_at')) {
                $table->timestamp('artisan_marked_complete_at')->nullable()->after('confirmed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('recurring_occurrences', function (Blueprint $table) {
            if (Schema::hasColumn('recurring_occurrences', 'artisan_marked_complete_at')) {
                $table->dropColumn('artisan_marked_complete_at');
            }
        });
    }
};
