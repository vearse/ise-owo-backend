<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Admin;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

final class AdminReportExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    #[Test]
    public function export_csv_returns_ok_for_operations_admin(): void
    {
        $admin = Admin::query()->create([
            'name' => 'Ops',
            'email' => 'ops-reports@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('operations_admin');

        $this->actingAs($admin, 'admin');

        $this->get(route('admin.reports.export', ['type' => 'jobs']).'?date_from='.now()->subDay()->format('Y-m-d').'&date_to='.now()->format('Y-m-d'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    #[Test]
    public function export_forbidden_without_reports_export_permission(): void
    {
        $admin = Admin::query()->create([
            'name' => 'Limited',
            'email' => 'limited-reports@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        /** @var Permission $perm */
        $perm = Permission::query()->where('name', 'reports.view')->where('guard_name', 'admin')->firstOrFail();
        $admin->givePermissionTo($perm);

        $this->actingAs($admin, 'admin');

        $this->get(route('admin.reports.export', ['type' => 'jobs']))->assertForbidden();
    }
}
