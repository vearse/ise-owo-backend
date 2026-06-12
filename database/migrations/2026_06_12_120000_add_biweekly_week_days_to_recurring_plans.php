<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recurring_plans', function (Blueprint $table) {
            $table->json('biweekly_week1_days')->nullable()->after('days_of_week');
            $table->json('biweekly_week2_days')->nullable()->after('biweekly_week1_days');
        });
    }

    public function down(): void
    {
        Schema::table('recurring_plans', function (Blueprint $table) {
            $table->dropColumn(['biweekly_week1_days', 'biweekly_week2_days']);
        });
    }
};
