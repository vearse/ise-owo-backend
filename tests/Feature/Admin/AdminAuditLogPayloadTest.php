<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Audit\AuditLogQueryService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AdminAuditLogPayloadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    #[Test]
    public function audit_row_normalizes_metadata_only_payload_into_new_values(): void
    {
        $user = User::factory()->create();

        $log = AuditLog::query()->create([
            'actor_type' => Admin::class,
            'actor_id' => Admin::query()->where('email', 'admin@iseowoapp.com')->value('id'),
            'action' => 'profile.updated',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'metadata' => [
                'platform' => 'ios',
                'fields' => ['name', 'phone'],
            ],
            'created_at' => now(),
        ]);

        $formatted = app(AuditLogQueryService::class)->formatRow($log);

        $this->assertSame([], $formatted['old_values']);
        $this->assertSame(['fields' => ['name', 'phone']], $formatted['new_values']);
        $this->assertSame([], $formatted['metadata']);
    }

    #[Test]
    public function audit_row_reads_legacy_old_and_new_from_metadata(): void
    {
        $user = User::factory()->create();

        $log = AuditLog::query()->create([
            'action' => 'legacy.change',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'metadata' => [
                'old' => ['status' => 'pending'],
                'new' => ['status' => 'approved'],
            ],
            'created_at' => now(),
        ]);

        $formatted = app(AuditLogQueryService::class)->formatRow($log);

        $this->assertSame(['status' => 'pending'], $formatted['old_values']);
        $this->assertSame(['status' => 'approved'], $formatted['new_values']);
    }
}
