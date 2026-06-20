<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_bundles', function (Blueprint $table): void {
            if (! Schema::hasColumn('customer_bundles', 'customer_marked_complete_at')) {
                $table->timestamp('customer_marked_complete_at')->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customer_bundles', function (Blueprint $table): void {
            if (Schema::hasColumn('customer_bundles', 'customer_marked_complete_at')) {
                $table->dropColumn('customer_marked_complete_at');
            }
        });
    }
};
