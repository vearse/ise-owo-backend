<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artisan_portfolio_photos', function (Blueprint $table) {
            $table->foreignId('artisan_service_id')->nullable()->after('service_category_id')->constrained('artisan_services')->cascadeOnDelete();
            $table->index(['artisan_profile_id', 'artisan_service_id'], 'artisan_portfolio_profile_service_idx');
        });

        // Backfill when exactly one artisan_service exists for profile + category.
        $photos = DB::table('artisan_portfolio_photos')
            ->whereNull('artisan_service_id')
            ->whereNotNull('service_category_id')
            ->get(['id', 'artisan_profile_id', 'service_category_id']);

        foreach ($photos as $row) {
            $serviceIds = DB::table('artisan_services')
                ->where('artisan_profile_id', $row->artisan_profile_id)
                ->where('service_category_id', $row->service_category_id)
                ->whereNull('deleted_at')
                ->pluck('id');

            if ($serviceIds->count() === 1) {
                DB::table('artisan_portfolio_photos')
                    ->where('id', $row->id)
                    ->update(['artisan_service_id' => $serviceIds->first()]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('artisan_portfolio_photos', function (Blueprint $table) {
            $table->dropForeign(['artisan_service_id']);
            $table->dropIndex('artisan_portfolio_profile_service_idx');
        });
    }
};
