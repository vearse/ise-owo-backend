<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_deletion_requests', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 32);
            $table->string('email', 255)->nullable();
            $table->string('reason', 64);
            $table->text('comments')->nullable();
            $table->string('status', 32)->default('pending');
            $table->string('ip_address', 45);
            $table->timestamps();

            $table->index(['phone', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_deletion_requests');
    }
};
