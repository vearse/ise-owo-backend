<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * 2026_06_17_120000 only extended the MySQL ENUM. PostgreSQL still rejects tier = experience,
     * which breaks job completion when {@see \App\Services\Artisan\ArtisanTierSyncService} runs.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE artisan_profiles MODIFY tier ENUM('starter', 'experience', 'trusted', 'pro', 'elite') NOT NULL DEFAULT 'starter'");

            return;
        }

        if ($driver !== 'pgsql') {
            return;
        }

        $schema = $this->pgsqlFirstSchemaName();

        $constraints = DB::select(
            'SELECT c.conname
             FROM pg_constraint c
             JOIN pg_class rel ON rel.oid = c.conrelid
             JOIN pg_namespace nsp ON nsp.oid = rel.relnamespace
             WHERE nsp.nspname = ?
               AND rel.relname = ?
               AND c.contype = ?
               AND pg_get_constraintdef(c.oid) ILIKE ?',
            [$schema, 'artisan_profiles', 'c', '%tier%']
        );

        foreach ($constraints as $row) {
            $name = $row->conname ?? null;
            if (! is_string($name) || $name === '') {
                continue;
            }
            DB::statement(sprintf(
                'ALTER TABLE artisan_profiles DROP CONSTRAINT IF EXISTS %s',
                $this->quotePgIdentifier($name),
            ));
        }

        DB::statement("ALTER TABLE artisan_profiles ADD CONSTRAINT artisan_profiles_tier_check CHECK (tier::text = ANY (ARRAY['starter'::character varying, 'experience'::character varying, 'trusted'::character varying, 'pro'::character varying, 'elite'::character varying]))");
    }

    public function down(): void
    {
        // Intentionally empty: reversing would reject existing experience rows.
    }

    private function pgsqlFirstSchemaName(): string
    {
        $path = DB::getConfig('search_path') ?? DB::getConfig('schema') ?? 'public';
        if (is_array($path)) {
            $path = (string) ($path[0] ?? 'public');
        }
        $path = trim((string) $path);
        if ($path === '') {
            return 'public';
        }
        if (str_contains($path, ',')) {
            return trim(explode(',', $path)[0]) ?: 'public';
        }

        return $path;
    }

    private function quotePgIdentifier(string $name): string
    {
        return '"'.str_replace('"', '""', $name).'"';
    }
};
