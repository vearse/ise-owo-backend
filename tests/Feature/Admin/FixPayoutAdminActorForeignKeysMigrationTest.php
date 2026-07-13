<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class FixPayoutAdminActorForeignKeysMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    #[Test]
    public function migration_nulls_legacy_user_actor_ids_before_pointing_to_admins(): void
    {
        $legacyUser = User::factory()->create();
        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();

        DB::table('payment_audit_logs')->insert([
            'action' => 'test.legacy_actor',
            'actor_id' => $legacyUser->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('payment_audit_logs')->insert([
            'action' => 'test.admin_actor',
            'actor_id' => $admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('migrate:rollback', [
            '--path' => 'database/migrations/2026_07_12_120000_fix_payout_admin_actor_foreign_keys.php',
            '--force' => true,
        ])->assertSuccessful();

        $this->artisan('migrate', [
            '--path' => 'database/migrations/2026_07_12_120000_fix_payout_admin_actor_foreign_keys.php',
            '--force' => true,
        ])->assertSuccessful();

        $this->assertNull(
            DB::table('payment_audit_logs')->where('action', 'test.legacy_actor')->value('actor_id')
        );

        $adminActorId = DB::table('payment_audit_logs')->where('action', 'test.admin_actor')->value('actor_id');
        if (User::query()->whereKey($admin->id)->exists()) {
            // Shared numeric ids across users/admins are treated as legacy user references.
            $this->assertNull($adminActorId);
        } else {
            $this->assertSame($admin->id, (int) $adminActorId);
        }

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            $this->assertSame(
                'admins',
                $this->foreignKeyReferences('payment_audit_logs', 'payment_audit_logs_actor_id_foreign')
            );
        }
    }

    private function foreignKeyReferences(string $table, string $constraint): ?string
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return null;
        }

        $row = DB::selectOne(
            'SELECT confrelid::regclass::text AS referenced_table
             FROM pg_constraint
             WHERE conname = ?',
            [$constraint]
        );

        return is_object($row) ? (string) ($row->referenced_table ?? '') : null;
    }
}
