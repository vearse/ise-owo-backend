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
        Schema::create('service_collections', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->string('group')->nullable(); // e.g., 'moving', 'events', 'maintenance'
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('service_collection_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_collection_id')->constrained()->onDelete('cascade');
            $table->foreignId('service_id')->constrained()->onDelete('cascade');
            $table->integer('step_order')->default(1); // sequence: 1st, 2nd, 3rd...
            $table->text('notes')->nullable(); // specific instructions for this service in this bundle
            $table->boolean('is_optional')->default(false);
            $table->timestamps();
        });

        Schema::create('collection_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_collection_id')->constrained()->onDelete('cascade');
            $table->string('name');              // 'Small / Intimate', 'Medium', 'Large'
            $table->text('description')->nullable();  // details for this tier
            $table->decimal('price', 10, 2);     // total price in Naira
            $table->decimal('estimated_hours', 5, 2); // total job duration
            $table->boolean('requires_materials')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_collection_items');
        Schema::dropIfExists('service_collections');
        Schema::dropIfExists('collection_tiers');
    }
};
