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
    public function split_migration_separates_user_and_admin_payment_audit_actors(): void
    {
        foreach ([
            'database/migrations/2026_07_21_231000_split_payment_audit_log_actors.php',
            'database/migrations/2026_07_12_120000_fix_payout_admin_actor_foreign_keys.php',
        ] as $path) {
            $this->artisan('migrate:rollback', ['--path' => $path, '--force' => true])->assertSuccessful();
        }

        $legacyUser = User::factory()->create();
        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();

        DB::table('payment_audit_logs')->insert([
            'action' => 'test.legacy_user_actor',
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

        $this->artisan('migrate', [
            '--path' => 'database/migrations/2026_07_12_120000_fix_payout_admin_actor_foreign_keys.php',
            '--force' => true,
        ])->assertSuccessful();

        $this->artisan('migrate', [
            '--path' => 'database/migrations/2026_07_21_231000_split_payment_audit_log_actors.php',
            '--force' => true,
        ])->assertSuccessful();

        $this->assertNull(
            DB::table('payment_audit_logs')->where('action', 'test.legacy_user_actor')->value('admin_actor_id')
        );
        $this->assertNull(
            DB::table('payment_audit_logs')->where('action', 'test.legacy_user_actor')->value('user_actor_id')
        );

        $adminActorId = DB::table('payment_audit_logs')->where('action', 'test.admin_actor')->value('admin_actor_id');
        if (User::query()->whereKey($admin->id)->exists()) {
            $this->assertNull($adminActorId);
        } else {
            $this->assertSame($admin->id, (int) $adminActorId);
        }

        $this->assertFalse(Schema::hasColumn('payment_audit_logs', 'actor_id'));
        $this->assertTrue(Schema::hasColumn('payment_audit_logs', 'user_actor_id'));
        $this->assertTrue(Schema::hasColumn('payment_audit_logs', 'admin_actor_id'));
    }
}
