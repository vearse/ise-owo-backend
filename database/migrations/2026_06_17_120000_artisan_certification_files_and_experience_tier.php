<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE artisan_profiles MODIFY tier ENUM('starter', 'experience', 'trusted', 'pro', 'elite') NOT NULL DEFAULT 'starter'");
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE artisan_profiles DROP CONSTRAINT IF EXISTS artisan_profiles_tier_check');
            DB::statement("ALTER TABLE artisan_profiles ADD CONSTRAINT artisan_profiles_tier_check CHECK (tier::text = ANY (ARRAY['starter'::character varying, 'experience'::character varying, 'trusted'::character varying, 'pro'::character varying, 'elite'::character varying]))");
        }

        Schema::table('artisan_certifications', function (Blueprint $table) {
            $table->foreignId('artisan_service_id')
                ->nullable()
                ->after('service_category_id')
                ->constrained('artisan_services')
                ->nullOnDelete();
            $table->index(['artisan_profile_id', 'artisan_service_id'], 'artisan_certs_profile_service_idx');
        });

        Schema::create('artisan_certification_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artisan_certification_id')->constrained('artisan_certifications')->cascadeOnDelete();
            $table->string('file_url');
            $table->string('file_type', 10);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['artisan_certification_id', 'sort_order'], 'artisan_cert_files_cert_sort_idx');
        });

        $rows = DB::table('artisan_certifications')
            ->whereNotNull('file_url')
            ->where('file_url', '!=', '')
            ->get(['id', 'file_url', 'file_type']);

        foreach ($rows as $row) {
            $exists = DB::table('artisan_certification_files')
                ->where('artisan_certification_id', $row->id)
                ->exists();
            if ($exists) {
                continue;
            }
            DB::table('artisan_certification_files')->insert([
                'artisan_certification_id' => $row->id,
                'file_url' => $row->file_url,
                'file_type' => $row->file_type ?? 'png',
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('artisan_certification_files');

        Schema::table('artisan_certifications', function (Blueprint $table) {
            $table->dropForeign(['artisan_service_id']);
            $table->dropIndex('artisan_certs_profile_service_idx');
            $table->dropColumn('artisan_service_id');
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE artisan_profiles MODIFY tier ENUM('starter', 'trusted', 'pro', 'elite') NOT NULL DEFAULT 'starter'");
        }
    }
};
