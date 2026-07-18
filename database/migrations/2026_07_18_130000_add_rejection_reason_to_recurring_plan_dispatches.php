<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recurring_plan_dispatches', function (Blueprint $table): void {
            $table->string('rejection_reason', 1000)->nullable()->after('responded_at');
        });
    }

    public function down(): void
    {
        Schema::table('recurring_plan_dispatches', function (Blueprint $table): void {
            $table->dropColumn('rejection_reason');
        });
    }
};
