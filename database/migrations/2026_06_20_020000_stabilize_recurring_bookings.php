<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recurring_plans', function (Blueprint $table) {
            if (! Schema::hasColumn('recurring_plans', 'days_of_month')) {
                $table->json('days_of_month')->nullable()->after('day_of_month');
            }
            if (! Schema::hasColumn('recurring_plans', 'replaced_from_plan_id')) {
                $table->foreignId('replaced_from_plan_id')->nullable()->after('original_job_id')
                    ->constrained('recurring_plans')->nullOnDelete();
            }
        });

        if (! Schema::hasTable('recurring_plan_dispatches')) {
            Schema::create('recurring_plan_dispatches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('recurring_plan_id')->constrained()->cascadeOnDelete();
                $table->foreignId('artisan_id')->constrained('users')->cascadeOnDelete();
                $table->string('status', 32)->default('sent');
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('responded_at')->nullable();
                $table->timestamps();

                $table->index(['artisan_id', 'status']);
                $table->index(['recurring_plan_id', 'status']);
            });
        }

        if (! Schema::hasTable('recurring_artisan_unavailability_logs')) {
            Schema::create('recurring_artisan_unavailability_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('recurring_plan_id');
                $table->foreign('recurring_plan_id', 'raul_plan_fk')
                    ->references('id')->on('recurring_plans')->cascadeOnDelete();
                $table->foreignId('recurring_occurrence_id');
                $table->foreign('recurring_occurrence_id', 'raul_occurrence_fk')
                    ->references('id')->on('recurring_occurrences')->cascadeOnDelete();
                $table->foreignId('artisan_id')->nullable();
                $table->foreign('artisan_id', 'raul_artisan_fk')
                    ->references('id')->on('users')->nullOnDelete();
                $table->timestamp('marked_at');
                $table->timestamps();

                $table->index(['recurring_plan_id', 'artisan_id', 'marked_at'], 'raul_plan_artisan_marked');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_artisan_unavailability_logs');
        Schema::dropIfExists('recurring_plan_dispatches');

        Schema::table('recurring_plans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('replaced_from_plan_id');
            $table->dropColumn('days_of_month');
        });
    }
};
