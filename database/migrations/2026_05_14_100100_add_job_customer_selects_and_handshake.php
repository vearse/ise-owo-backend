<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->boolean('customer_selects_artisan')->default(false)->after('target_artisan_id');
            $table->decimal('handshake_pending_price', 12, 2)->nullable()->after('agreed_price');
            $table->string('handshake_status', 32)->nullable()->after('handshake_pending_price');
            $table->timestamp('handshake_updated_at')->nullable()->after('handshake_status');
        });
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->dropColumn([
                'customer_selects_artisan',
                'handshake_pending_price',
                'handshake_status',
                'handshake_updated_at',
            ]);
        });
    }
};
