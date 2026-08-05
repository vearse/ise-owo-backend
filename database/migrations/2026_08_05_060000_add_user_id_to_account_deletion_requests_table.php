<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('account_deletion_requests', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('processed_at')->nullable()->after('ip_address');
            $table->foreignId('processed_by_admin_id')
                ->nullable()
                ->after('processed_at')
                ->constrained('admins')
                ->nullOnDelete();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('account_deletion_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('processed_by_admin_id');
            $table->dropColumn('processed_at');
            $table->dropConstrainedForeignId('user_id');
            $table->dropIndex(['status', 'created_at']);
        });
    }
};
