<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recurring_artisan_unavailability_logs', function (Blueprint $table) {
            if (! Schema::hasColumn('recurring_artisan_unavailability_logs', 'action_type')) {
                $table->string('action_type', 32)->default('unavailable')->after('artisan_id');
            }
            if (! Schema::hasColumn('recurring_artisan_unavailability_logs', 'actor_user_id')) {
                $table->foreignId('actor_user_id')->nullable()->after('action_type');
                $table->foreign('actor_user_id', 'raul_actor_user_fk')
                    ->references('id')->on('users')->nullOnDelete();
            }
        });

        Schema::table('recurring_plans', function (Blueprint $table) {
            if (! Schema::hasColumn('recurring_plans', 'stopped_reason')) {
                $table->text('stopped_reason')->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('recurring_plans', function (Blueprint $table) {
            if (Schema::hasColumn('recurring_plans', 'stopped_reason')) {
                $table->dropColumn('stopped_reason');
            }
        });

        Schema::table('recurring_artisan_unavailability_logs', function (Blueprint $table) {
            if (Schema::hasColumn('recurring_artisan_unavailability_logs', 'actor_user_id')) {
                $table->dropConstrainedForeignId('actor_user_id');
            }
            if (Schema::hasColumn('recurring_artisan_unavailability_logs', 'action_type')) {
                $table->dropColumn('action_type');
            }
        });
    }
};
