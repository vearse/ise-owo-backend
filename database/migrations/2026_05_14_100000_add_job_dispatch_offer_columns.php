<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_dispatches', function (Blueprint $table) {
            $table->decimal('offered_price', 12, 2)->nullable()->after('rejection_reason');
            $table->text('offer_note')->nullable()->after('offered_price');
            $table->decimal('offer_duration_hours', 8, 2)->nullable()->after('offer_note');
            $table->timestamp('offered_at')->nullable()->after('offer_duration_hours');
        });
    }

    public function down(): void
    {
        Schema::table('job_dispatches', function (Blueprint $table) {
            $table->dropColumn(['offered_price', 'offer_note', 'offer_duration_hours', 'offered_at']);
        });
    }
};
