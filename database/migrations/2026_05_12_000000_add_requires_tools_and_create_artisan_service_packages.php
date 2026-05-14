<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_packages', function (Blueprint $table) {
            $table->boolean('requires_materials')->default(false)->after('estimated_hours');
        });

        Schema::table('artisan_services', function (Blueprint $table) {
            $table->boolean('is_primary')->default(false)->after('status');
            $table->boolean('materials_included')->nullable()->after('is_primary');
            $table->index(['artisan_profile_id', 'is_primary'], 'artisan_services_profile_primary_idx');
        });

        Schema::dropIfExists('artisan_service_packages');

        Schema::create('artisan_service_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artisan_service_id')->constrained('artisan_services')->cascadeOnDelete();
            $table->string('name');
            $table->string('label')->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->decimal('estimated_hours', 5, 2)->nullable();
            $table->boolean('requires_materials')->default(false);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['artisan_service_id', 'sort_order'], 'artisan_svc_pkgs_service_sort_idx');
        });

        $this->backfillPrimaryAndPackages();
    }

    public function down(): void
    {
        Schema::dropIfExists('artisan_service_packages');

        Schema::table('artisan_services', function (Blueprint $table) {
            $table->dropIndex('artisan_services_profile_primary_idx');
            $table->dropColumn(['is_primary', 'materials_included']);
        });

        Schema::table('service_packages', function (Blueprint $table) {
            $table->dropColumn(['requires_materials']);
        });
    }

    private function backfillPrimaryAndPackages(): void
    {
        $profiles = DB::table('artisan_profiles')->pluck('id');

        foreach ($profiles as $profileId) {
            $firstId = DB::table('artisan_services')
                ->where('artisan_profile_id', $profileId)
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->value('id');

            if ($firstId !== null) {
                DB::table('artisan_services')
                    ->where('artisan_profile_id', $profileId)
                    ->whereNull('deleted_at')
                    ->update(['is_primary' => false]);

                DB::table('artisan_services')
                    ->where('id', $firstId)
                    ->update(['is_primary' => true]);
            }
        }

        $services = DB::table('artisan_services')->whereNull('deleted_at')->get();

        $now = now();
        foreach ($services as $svc) {
            $already = DB::table('artisan_service_packages')
                ->where('artisan_service_id', $svc->id)
                ->exists();
            if ($already) {
                continue;
            }

            $price = 0;
            if ($svc->price_type !== 'negotiable' && $svc->price_amount !== null && $svc->price_amount !== '') {
                $price = (float) $svc->price_amount;
            } elseif ($svc->service_id) {
                $catalogPrice = DB::table('services')->where('id', $svc->service_id)->value('price');
                if ($catalogPrice !== null && $catalogPrice !== '') {
                    $price = (float) $catalogPrice;
                }
            }

            DB::table('artisan_service_packages')->insert([
                'artisan_service_id' => $svc->id,
                'name' => 'Standard',
                'label' => null,
                'description' => null,
                'price' => $price,
                'estimated_hours' => null,
                'requires_materials' => false,
                'sort_order' => 0,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
