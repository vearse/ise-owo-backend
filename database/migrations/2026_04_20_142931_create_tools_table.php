<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
       Schema::create('tools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->nullable(); // MaterialIcons/...
            $table->string('category')->nullable(); // e.g., 'Electrical', 'Plumbing'
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

         Schema::create('service_tools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->onDelete('cascade');
            $table->foreignId('tool_id')->constrained()->onDelete('cascade');
            $table->boolean('is_required')->default(false);
            $table->boolean('is_recommended')->default(false);
            $table->integer('priority')->default(0); // lower = higher priority
            $table->timestamps();

            $table->unique(['service_id', 'tool_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tools');

        Schema::dropIfExists('service_tool');
    }
};
