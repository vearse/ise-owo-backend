<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trusted_devices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('device_id_hash', 64);
            $table->string('device_name', 120)->nullable();
            $table->string('platform', 16);
            $table->string('app_version', 32)->nullable();
            $table->timestamp('trusted_at');
            $table->timestamp('last_used_at');
            $table->boolean('is_active')->default(true);
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoke_reason', 64)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'device_id_hash']);
            $table->index(['user_id', 'is_active', 'last_used_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trusted_devices');
    }
};
