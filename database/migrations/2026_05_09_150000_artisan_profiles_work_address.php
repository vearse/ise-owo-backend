<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table): void {
            $table->string('work_address', 500)->nullable()->after('coverage_lga_ids');
        });
    }

    public function down(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table): void {
            $table->dropColumn('work_address');
        });
    }
};
