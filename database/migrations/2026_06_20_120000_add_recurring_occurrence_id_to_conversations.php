<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            $table->foreignId('recurring_occurrence_id')
                ->nullable()
                ->after('job_id')
                ->constrained('recurring_occurrences')
                ->nullOnDelete();

            $table->unique('recurring_occurrence_id');
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('recurring_occurrence_id');
        });
    }
};
