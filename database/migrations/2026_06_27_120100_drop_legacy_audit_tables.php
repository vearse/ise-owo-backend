<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('user_activity_logs');
        Schema::dropIfExists('activity_log');
    }

    public function down(): void
    {
        // Legacy tables are not recreated — restore from backup if needed.
    }
};
