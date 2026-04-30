<?php

use App\Models\Job;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_cancellations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->unique()->constrained('jobs')->cascadeOnDelete();
            $table->text('cancellation_reason')->nullable();
            $table->string('cancellation_reason_code', 64)->nullable();
            $table->text('cancellation_note')->nullable();
            $table->enum('cancellation_party', ['customer', 'artisan', 'system', 'admin'])->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Job::query()
            ->where(function ($q) {
                $q->whereNotNull('cancelled_at')
                    ->orWhereNotNull('cancellation_reason_code')
                    ->orWhere('status', 'cancelled');
            })
            ->each(function (Job $job): void {
                if ($job->cancellation()->exists()) {
                    return;
                }
                $job->cancellation()->create([
                    'cancellation_reason' => $job->cancellation_reason,
                    'cancellation_reason_code' => $job->cancellation_reason_code?->value,
                    'cancellation_note' => $job->cancellation_note,
                    'cancellation_party' => $job->cancellation_party?->value,
                    'cancelled_at' => $job->cancelled_at,
                    'cancelled_by' => $job->cancelled_by,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_cancellations');
    }
};
