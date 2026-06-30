<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recurring_plans', function (Blueprint $table): void {
            if (! Schema::hasColumn('recurring_plans', 'stop_requested_at')) {
                $table->timestamp('stop_requested_at')->nullable()->after('stopped_reason');
            }
            if (! Schema::hasColumn('recurring_plans', 'stop_request_note')) {
                $table->text('stop_request_note')->nullable()->after('stop_requested_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('recurring_plans', function (Blueprint $table): void {
            if (Schema::hasColumn('recurring_plans', 'stop_request_note')) {
                $table->dropColumn('stop_request_note');
            }
            if (Schema::hasColumn('recurring_plans', 'stop_requested_at')) {
                $table->dropColumn('stop_requested_at');
            }
        });
    }
};
