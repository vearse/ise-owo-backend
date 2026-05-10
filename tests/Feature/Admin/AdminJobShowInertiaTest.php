<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Models\Admin;
use App\Models\Job;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AdminJobShowInertiaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function makeOperationalJob(User $customer): Job
    {
        return Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'title' => 'Test booking',
            'description' => 'unit',
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Pending,
        ]);
    }

    #[Test]
    public function support_admin_can_view_job_show(): void
    {
        $customer = User::factory()->create();
        $job = $this->makeOperationalJob($customer);

        $admin = Admin::query()->create([
            'name' => 'Support',
            'email' => 'support-panel@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('support_admin');

        $this->actingAs($admin, 'admin');

        $this->get(route('admin.jobs.show', $job))->assertOk();
    }

    #[Test]
    public function omits_admin_activities_when_admin_lacks_activity_logs_permission(): void
    {
        $customer = User::factory()->create();
        $job = $this->makeOperationalJob($customer);

        $admin = Admin::query()->create([
            'name' => 'Ops',
            'email' => 'ops-panel@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('operations_admin');

        $this->actingAs($admin, 'admin');

        $response = $this->get(route('admin.jobs.show', $job));
        $response->assertOk();

        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/Jobs/Show')
            ->missing('adminActivities'));
    }

    #[Test]
    public function exposes_admin_activities_when_admin_can_view_activity_logs(): void
    {
        $customer = User::factory()->create();
        $job = $this->makeOperationalJob($customer);

        $admin = Admin::query()->create([
            'name' => 'Auditor',
            'email' => 'audit-panel@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->syncPermissions(['jobs.view', 'activity_logs.view']);

        $this->actingAs($admin, 'admin');

        $response = $this->get(route('admin.jobs.show', $job));
        $response->assertOk();

        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/Jobs/Show')
            ->has('adminActivities'));
    }
}
