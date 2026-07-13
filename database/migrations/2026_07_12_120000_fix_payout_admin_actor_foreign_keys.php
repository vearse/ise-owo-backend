<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // These columns originally referenced users.id; clear legacy user IDs and orphans
        // before re-pointing the FK at admins.id.
        DB::table('payout_requests')
            ->whereNotNull('admin_actor_id')
            ->where(function ($query): void {
                $query->whereIn('admin_actor_id', DB::table('users')->select('id'))
                    ->orWhereNotIn('admin_actor_id', DB::table('admins')->select('id'));
            })
            ->update(['admin_actor_id' => null]);

        DB::table('payment_audit_logs')
            ->whereNotNull('actor_id')
            ->where(function ($query): void {
                $query->whereIn('actor_id', DB::table('users')->select('id'))
                    ->orWhereNotIn('actor_id', DB::table('admins')->select('id'));
            })
            ->update(['actor_id' => null]);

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
