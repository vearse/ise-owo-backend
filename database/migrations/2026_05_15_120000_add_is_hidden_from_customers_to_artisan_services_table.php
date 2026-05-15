<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artisan_services', function (Blueprint $table): void {
            $table->boolean('is_hidden_from_customers')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('artisan_services', function (Blueprint $table): void {
            $table->dropColumn('is_hidden_from_customers');
        });
    }
};
