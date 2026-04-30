<?php

use App\Models\Service;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('whatsapp_number', 24)->nullable()->after('phone');
            $table->timestamp('whatsapp_linked_at')->nullable()->after('whatsapp_number');
        });

        Schema::table('artisan_services', function (Blueprint $table) {
            $table->unsignedBigInteger('service_id')->nullable()->after('artisan_profile_id');
        });

        $this->backfillArtisanServiceIds();

        DB::table('artisan_services')->whereNull('service_id')->delete();

        Schema::table('artisan_services', function (Blueprint $table) {
            $table->dropUnique(['artisan_profile_id', 'service_category_id']);
        });

        Schema::table('artisan_services', function (Blueprint $table) {
            $table->foreign('service_id')->references('id')->on('services')->cascadeOnDelete();
        });

        Schema::table('artisan_services', function (Blueprint $table) {
            $table->unsignedBigInteger('service_id')->nullable(false)->change();
        });

        Schema::table('artisan_services', function (Blueprint $table) {
            $table->unique(['artisan_profile_id', 'service_id']);
        });

        $svcRows = DB::table('artisan_services')->select('id', 'service_id')->get();
        foreach ($svcRows as $svcRow) {
            $cid = DB::table('services')->where('id', $svcRow->service_id)->value('service_category_id');
            if ($cid) {
                DB::table('artisan_services')->where('id', $svcRow->id)->update(['service_category_id' => $cid]);
            }
        }

        Schema::table('artisan_profiles', function (Blueprint $table) {
            $table->foreignId('preferred_catalog_service_id')->nullable()->after('user_id')->constrained('services')->nullOnDelete();
        });

        $this->backfillPreferredCatalogServices();

        Schema::table('artisan_profiles', function (Blueprint $table) {
            $table->dropForeign(['preferred_service_id']);
        });

        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            Schema::table('artisan_profiles', function (Blueprint $table) {
                $table->dropIndex(['preferred_service_id']);
            });
        }

        Schema::table('artisan_profiles', function (Blueprint $table) {
            $table->dropColumn('preferred_service_id');
        });
    }

    public function down(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table) {
            $table->foreignId('preferred_service_id')->nullable()->after('user_id')->constrained('service_categories')->nullOnDelete();
        });

        $profiles = DB::table('artisan_profiles')->select('id', 'preferred_catalog_service_id')->whereNotNull('preferred_catalog_service_id')->get();
        foreach ($profiles as $p) {
            $catId = DB::table('services')->where('id', $p->preferred_catalog_service_id)->value('service_category_id');
            if ($catId) {
                DB::table('artisan_profiles')->where('id', $p->id)->update(['preferred_service_id' => $catId]);
            }
        }

        Schema::table('artisan_profiles', function (Blueprint $table) {
            $table->dropForeign(['preferred_catalog_service_id']);
            $table->dropColumn('preferred_catalog_service_id');
        });

        Schema::table('artisan_services', function (Blueprint $table) {
            $table->dropUnique(['artisan_profile_id', 'service_id']);
        });

        Schema::table('artisan_services', function (Blueprint $table) {
            $table->dropForeign(['service_id']);
        });

        Schema::table('artisan_services', function (Blueprint $table) {
            $table->dropColumn('service_id');
        });

        Schema::table('artisan_services', function (Blueprint $table) {
            $table->unique(['artisan_profile_id', 'service_category_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_number', 'whatsapp_linked_at']);
        });
    }

    private function backfillArtisanServiceIds(): void
    {
        $rows = DB::table('artisan_services')->select('id', 'service_category_id')->get();
        foreach ($rows as $row) {
            $serviceId = Service::query()
                ->where('service_category_id', $row->service_category_id)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->value('id');

            if (! $serviceId) {
                $serviceId = Service::query()
                    ->where('service_category_id', $row->service_category_id)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->value('id');
            }

            if ($serviceId) {
                DB::table('artisan_services')->where('id', $row->id)->update(['service_id' => $serviceId]);
            }
        }
    }

    private function backfillPreferredCatalogServices(): void
    {
        $profiles = DB::table('artisan_profiles')->select('id', 'preferred_service_id')->whereNotNull('preferred_service_id')->get();
        foreach ($profiles as $p) {
            $catId = $p->preferred_service_id;
            $serviceId = Service::query()
                ->where('service_category_id', $catId)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->value('id');

            if (! $serviceId) {
                $serviceId = Service::query()
                    ->where('service_category_id', $catId)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->value('id');
            }

            if ($serviceId) {
                DB::table('artisan_profiles')->where('id', $p->id)->update([
                    'preferred_catalog_service_id' => $serviceId,
                ]);
            }
        }
    }
};
