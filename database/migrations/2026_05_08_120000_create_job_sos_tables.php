<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_sos_alerts', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->foreignId('raised_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 32);
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->decimal('last_latitude', 10, 7)->nullable();
            $table->decimal('last_longitude', 11, 7)->nullable();
            $table->decimal('last_accuracy', 12, 4)->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('acknowledged_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();

            $table->index(['job_id', 'ended_at']);
            $table->index('raised_by_user_id');
        });

        Schema::create('job_sos_locations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('job_sos_alert_id')->constrained('job_sos_alerts')->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 11, 7);
            $table->decimal('accuracy', 12, 4)->nullable();
            $table->timestampTz('recorded_at');
            $table->timestamps();

            $table->index(['job_sos_alert_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_sos_locations');
        Schema::dropIfExists('job_sos_alerts');
    }
};
