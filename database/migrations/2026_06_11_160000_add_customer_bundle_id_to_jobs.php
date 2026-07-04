<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs', function (Blueprint $table): void {
            if (! Schema::hasColumn('jobs', 'customer_bundle_id')) {
                $table->unsignedBigInteger('customer_bundle_id')->nullable()->after('customer_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table): void {
            if (Schema::hasColumn('jobs', 'customer_bundle_id')) {
                $table->dropColumn('customer_bundle_id');
            }
        });
    }
};
