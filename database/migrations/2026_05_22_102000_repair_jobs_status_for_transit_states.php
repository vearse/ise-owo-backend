<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The previous migration (2026_04_17_100000) no-ops on PostgreSQL, so production can be stuck
     * with a CHECK constraint / column that still rejects on_the_way and artisan_arrived.
     * MySQL ENUM can also be wrong if the schema was restored without re-running ALTERs.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE jobs MODIFY COLUMN status ENUM(
                'pending',
                'dispatching',
                'accepted',
                'on_the_way',
                'artisan_arrived',
                'in_progress',
                'completed',
                'cancelled',
                'disputed'
            ) NOT NULL DEFAULT 'pending'");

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
            [$schema, 'jobs', 'c', '%status%']
        );

        foreach ($constraints as $row) {
            $name = $row->conname ?? null;
            if (! is_string($name) || $name === '') {
                continue;
            }
            DB::statement(sprintf('ALTER TABLE jobs DROP CONSTRAINT IF EXISTS %s', $this->quotePgIdentifier($name)));
        }

        DB::statement('ALTER TABLE jobs ALTER COLUMN status DROP DEFAULT');
        DB::statement('ALTER TABLE jobs ALTER COLUMN status TYPE VARCHAR(32) USING status::text');
        DB::statement("ALTER TABLE jobs ALTER COLUMN status SET DEFAULT 'pending'");
    }

    public function down(): void
    {
        // Intentionally empty: reversing would risk rejecting existing on_the_way rows.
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
