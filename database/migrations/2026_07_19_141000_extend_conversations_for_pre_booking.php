<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            $table->string('type', 24)->default('job')->after('uuid');
            $table->unsignedBigInteger('pre_booking_inquiry_id')->nullable()->after('job_id');
        });

        // Drop unique + FK on job_id so pre-booking rows can omit a job.
        Schema::table('conversations', function (Blueprint $table): void {
            $table->dropForeign(['job_id']);
            $table->dropUnique(['job_id']);
        });

        Schema::table('conversations', function (Blueprint $table): void {
            $table->unsignedBigInteger('job_id')->nullable()->change();
            $table->foreign('job_id')->references('id')->on('jobs')->cascadeOnDelete();
            $table->unique('job_id');
            $table->foreign('pre_booking_inquiry_id')
                ->references('id')
                ->on('pre_booking_inquiries')
                ->nullOnDelete();
            $table->unique('pre_booking_inquiry_id');
            $table->index(['type', 'status', 'last_message_at']);
        });

        // Existing rows are job chats.
        DB::table('conversations')->where(function ($q): void {
            $q->whereNull('type')->orWhere('type', '');
        })->update(['type' => 'job']);
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            $table->dropForeign(['pre_booking_inquiry_id']);
            $table->dropUnique(['pre_booking_inquiry_id']);
            $table->dropColumn('pre_booking_inquiry_id');
            $table->dropIndex(['type', 'status', 'last_message_at']);
            $table->dropColumn('type');
            $table->dropForeign(['job_id']);
            $table->dropUnique(['job_id']);
        });

        // Requiring job_id again will fail if any null rows exist — delete pre-booking first in down.
        DB::table('conversations')->whereNull('job_id')->delete();

        Schema::table('conversations', function (Blueprint $table): void {
            $table->unsignedBigInteger('job_id')->nullable(false)->change();
            $table->foreign('job_id')->references('id')->on('jobs')->cascadeOnDelete();
            $table->unique('job_id');
        });
    }
};
