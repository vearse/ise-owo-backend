<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE artisan_certifications DROP CONSTRAINT IF EXISTS artisan_certifications_verification_status_check');
        DB::statement(
            "ALTER TABLE artisan_certifications ADD CONSTRAINT artisan_certifications_verification_status_check CHECK (verification_status::text = ANY (ARRAY['unverified'::character varying, 'verified'::character varying, 'rejected'::character varying, 'need_review'::character varying]))"
        );
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE artisan_certifications DROP CONSTRAINT IF EXISTS artisan_certifications_verification_status_check');
        DB::statement(
            "ALTER TABLE artisan_certifications ADD CONSTRAINT artisan_certifications_verification_status_check CHECK (verification_status::text = ANY (ARRAY['unverified'::character varying, 'verified'::character varying, 'rejected'::character varying]))"
        );
    }
};
