<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class UserAuditTimelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_show_includes_actions_by_user_and_on_user(): void
    {
        Permission::findOrCreate('activity_logs.view', 'admin');
        Permission::findOrCreate('users.view', 'admin');
        $role = Role::findOrCreate('super_admin', 'admin');
        $role->syncPermissions(['activity_logs.view', 'users.view']);

        $admin = Admin::query()->create([
            'name' => 'Audit Admin',
            'email' => 'audit-admin@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $admin->assignRole('super_admin');

        $user = User::factory()->create(['user_type' => \App\Enums\UserType::User]);

        $audit = app(AuditService::class);

        $audit->log(action: 'job.published', auditable: $user, actor: $user);
        $audit->log(action: 'user.suspended', auditable: $user, actor: $admin);

        $response = $this->actingAs($admin, 'admin')->get("/admin/users/{$user->id}/audit");

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Users/Audit')
            ->has('auditLogs', 2)
            ->where('auditLogs', fn ($logs) => collect($logs)->pluck('action')->sort()->values()->all() === ['job.published', 'user.suspended'])
        );

        $showResponse = $this->actingAs($admin, 'admin')->get("/admin/users/{$user->id}");
        $showResponse->assertOk();
        $showResponse->assertInertia(fn ($page) => $page
            ->component('Admin/Users/Show')
            ->where('canViewAudit', true)
            ->missing('auditLogs')
        );

        $this->assertSame(2, AuditLog::query()->count());
    }
}
