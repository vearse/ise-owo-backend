<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_dispatches', function (Blueprint $table) {
            $table->decimal('handshake_pending_price', 12, 2)->nullable()->after('offered_at');
            $table->string('handshake_status')->nullable()->after('handshake_pending_price');
            $table->timestamp('handshake_updated_at')->nullable()->after('handshake_status');
            $table->timestamp('price_agreed_at')->nullable()->after('handshake_updated_at');
        });
    }

    public function down(): void
    {
        Schema::table('job_dispatches', function (Blueprint $table) {
            $table->dropColumn([
                'handshake_pending_price',
                'handshake_status',
                'handshake_updated_at',
                'price_agreed_at',
            ]);
        });
    }
};
