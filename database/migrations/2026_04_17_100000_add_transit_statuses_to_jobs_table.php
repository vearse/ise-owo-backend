<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE jobs MODIFY COLUMN status ENUM(
                'pending',
                'dispatching',
                'accepted',
                'on_the_way',
                'artisan_arrived',
                'in_progress',
                'completed',
                'cancelled',
                'disputed'
            ) NOT NULL DEFAULT 'pending'");

            return;
        }

        if ($driver !== 'sqlite') {
            return;
        }

        Schema::table('jobs', function (Blueprint $table) {
            $table->dropIndex(['status', 'scheduled_date']);
            $table->dropIndex(['customer_id', 'status']);
            $table->dropIndex(['artisan_id', 'status']);
            $table->dropIndex('jobs_lga_cat_status_idx');
        });

        Schema::table('jobs', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('jobs', function (Blueprint $table) {
            $table->string('status', 32)->default('pending');
        });

        Schema::table('jobs', function (Blueprint $table) {
            $table->index(['status', 'scheduled_date']);
            $table->index(['customer_id', 'status']);
            $table->index(['artisan_id', 'status']);
            $table->index(['lga_id', 'service_category_id', 'status'], 'jobs_lga_cat_status_idx');
        });
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE jobs MODIFY COLUMN status ENUM(
                'pending',
                'dispatching',
                'accepted',
                'in_progress',
                'completed',
                'cancelled',
                'disputed'
            ) NOT NULL DEFAULT 'pending'");

            return;
        }

        if ($driver !== 'sqlite') {
            return;
        }

        Schema::table('jobs', function (Blueprint $table) {
            $table->dropIndex(['status', 'scheduled_date']);
            $table->dropIndex(['customer_id', 'status']);
            $table->dropIndex(['artisan_id', 'status']);
            $table->dropIndex('jobs_lga_cat_status_idx');
        });

        Schema::table('jobs', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('jobs', function (Blueprint $table) {
            $table->enum('status', [
                'pending', 'dispatching', 'accepted', 'in_progress', 'completed', 'cancelled', 'disputed',
            ])->default('pending');
        });

        Schema::table('jobs', function (Blueprint $table) {
            $table->index(['status', 'scheduled_date']);
            $table->index(['customer_id', 'status']);
            $table->index(['artisan_id', 'status']);
            $table->index(['lga_id', 'service_category_id', 'status'], 'jobs_lga_cat_status_idx');
        });
    }
};
