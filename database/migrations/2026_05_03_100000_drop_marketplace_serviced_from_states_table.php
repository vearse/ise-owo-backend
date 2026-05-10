<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('states', function (Blueprint $table): void {
            if (Schema::hasColumn('states', 'marketplace_serviced')) {
                $table->dropColumn('marketplace_serviced');
            }
        });
    }

    public function down(): void
    {
        Schema::table('states', function (Blueprint $table): void {
            if (! Schema::hasColumn('states', 'marketplace_serviced')) {
                $table->boolean('marketplace_serviced')->default(true)->after('is_active');
            }
        });
    }
};
