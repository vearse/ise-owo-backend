<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_locations', function (Blueprint $table): void {
            $table->decimal('latitude', 10, 7)->nullable()->after('street_address');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->string('place_id', 255)->nullable()->after('longitude');
            $table->string('map_provider', 32)->nullable()->after('place_id');
            $table->unsignedSmallInteger('location_accuracy_meters')->nullable()->after('map_provider');
        });
    }

    public function down(): void
    {
        Schema::table('user_locations', function (Blueprint $table): void {
            $table->dropColumn([
                'latitude',
                'longitude',
                'place_id',
                'map_provider',
                'location_accuracy_meters',
            ]);
        });
    }
};
