<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->timestamp('reschedule_requested_at')->nullable()->after('rescheduled_at');
            $table->boolean('needs_reschedule_ack')->default(false)->after('reschedule_requested_at');
        });

        Schema::create('job_dispatch_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->foreignId('artisan_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source', 32);
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['job_id', 'created_at']);
        });

        Schema::table('states', function (Blueprint $table) {
            $table->boolean('marketplace_serviced')->default(true)->after('is_active');
        });

        Schema::table('tools', function (Blueprint $table) {
            $table->text('description')->nullable()->after('category');
        });
    }

    public function down(): void
    {
        Schema::table('tools', function (Blueprint $table) {
            $table->dropColumn('description');
        });

        Schema::table('states', function (Blueprint $table) {
            $table->dropColumn('marketplace_serviced');
        });

        Schema::dropIfExists('job_dispatch_events');

        Schema::table('jobs', function (Blueprint $table) {
            $table->dropColumn(['reschedule_requested_at', 'needs_reschedule_ack']);
        });
    }
};
