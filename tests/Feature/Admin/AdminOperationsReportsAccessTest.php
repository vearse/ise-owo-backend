<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Admin;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AdminOperationsReportsAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    #[Test]
    public function operations_admin_can_view_reports_index(): void
    {
        $admin = $this->operationsAdmin();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Reports/Index'));
    }

    #[Test]
    public function operations_admin_can_view_artisan_statistics_report(): void
    {
        $admin = $this->operationsAdmin();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.reports.statistics'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Reports/Statistics'));
    }

    #[Test]
    public function operations_admin_has_reports_view_permission(): void
    {
        $admin = $this->operationsAdmin();

        $this->assertTrue($admin->can('reports.view'));
        $this->assertFalse($admin->can('reports.export'));
    }

    private function operationsAdmin(): Admin
    {
        $admin = Admin::query()->create([
            'name' => 'Ops Operator',
            'email' => 'ops-operator@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('operations_admin');

        return $admin;
    }
}
