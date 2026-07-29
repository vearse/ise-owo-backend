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
    public function audit_row_preserves_full_metadata_including_client_fields(): void
    {
        $user = User::factory()->create();

        $log = AuditLog::query()->create([
            'actor_type' => Admin::class,
            'actor_id' => Admin::query()->where('email', 'admin@iseowoapp.com')->value('id'),
            'action' => 'profile.updated',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'old_values' => ['name' => 'Old Name'],
            'new_values' => ['name' => 'New Name'],
            'metadata' => [
                'platform' => 'ios',
                'phone_type' => 'ios',
                'device_name' => 'iPhone 15',
                'app_version' => '1.2.3',
                'fields' => ['name'],
            ],
            'created_at' => now(),
        ]);

        $formatted = app(AuditLogQueryService::class)->formatRow($log);

        $this->assertSame(['name' => 'Old Name'], $formatted['old_values']);
        $this->assertSame(['name' => 'New Name'], $formatted['new_values']);
        $this->assertSame('ios', $formatted['metadata']['platform']);
        $this->assertSame('ios', $formatted['metadata']['phone_type']);
        $this->assertSame('iPhone 15', $formatted['metadata']['device_name']);
        $this->assertSame('1.2.3', $formatted['metadata']['app_version']);
        $this->assertSame(['name'], $formatted['metadata']['fields']);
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
        $this->assertArrayNotHasKey('old', $formatted['metadata']);
        $this->assertArrayNotHasKey('new', $formatted['metadata']);
    }
}
