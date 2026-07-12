<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payout_requests', function (Blueprint $table): void {
            $table->dropForeign(['admin_actor_id']);
            $table->foreign('admin_actor_id')->references('id')->on('admins')->nullOnDelete();
        });

        Schema::table('payment_audit_logs', function (Blueprint $table): void {
            $table->dropForeign(['actor_id']);
            $table->foreign('actor_id')->references('id')->on('admins')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payment_audit_logs', function (Blueprint $table): void {
            $table->dropForeign(['actor_id']);
            $table->foreign('actor_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('payout_requests', function (Blueprint $table): void {
            $table->dropForeign(['admin_actor_id']);
            $table->foreign('admin_actor_id')->references('id')->on('users')->nullOnDelete();
        });
    }
};
