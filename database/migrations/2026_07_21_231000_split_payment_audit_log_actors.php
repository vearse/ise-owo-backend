<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_audit_logs', function (Blueprint $table): void {
            $table->foreignId('user_actor_id')->nullable()->after('subject_id')->constrained('users')->nullOnDelete();
            $table->foreignId('admin_actor_id')->nullable()->after('user_actor_id')->constrained('admins')->nullOnDelete();
        });

        $adminIds = DB::table('admins')->pluck('id')->all();
        $userIds = DB::table('users')->pluck('id')->all();
        $adminIdSet = array_fill_keys(array_map('intval', $adminIds), true);
        $userIdSet = array_fill_keys(array_map('intval', $userIds), true);

        DB::table('payment_audit_logs')
            ->whereNotNull('actor_id')
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($adminIdSet, $userIdSet): void {
                foreach ($rows as $row) {
                    $actorId = (int) $row->actor_id;
                    $updates = [];

                    if (isset($userIdSet[$actorId]) && ! isset($adminIdSet[$actorId])) {
                        $updates['user_actor_id'] = $actorId;
                    } elseif (isset($adminIdSet[$actorId])) {
                        // Post-fix migration, actor_id referenced admins (legacy user ids were cleared).
                        $updates['admin_actor_id'] = $actorId;
                    }

                    if ($updates !== []) {
                        DB::table('payment_audit_logs')
                            ->where('id', $row->id)
                            ->update($updates);
                    }
                }
            });

        Schema::table('payment_audit_logs', function (Blueprint $table): void {
            $table->dropForeign(['actor_id']);
            $table->dropColumn('actor_id');
        });
    }

    public function down(): void
    {
        Schema::table('payment_audit_logs', function (Blueprint $table): void {
            $table->foreignId('actor_id')->nullable()->after('subject_id')->constrained('admins')->nullOnDelete();
        });

        DB::table('payment_audit_logs')
            ->whereNotNull('admin_actor_id')
            ->update(['actor_id' => DB::raw('admin_actor_id')]);

        Schema::table('payment_audit_logs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_actor_id');
            $table->dropConstrainedForeignId('admin_actor_id');
        });
    }
};
