<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\UserType;
use App\Models\Admin;
use App\Models\Job;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AdminDashboardCompletedJobsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_dashboard_completed_jobs_excludes_cancelled(): void
    {
        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $cat = ServiceCategory::query()->create([
            'name' => 'Plumbing',
            'slug' => 'plumbing-dash-test',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Fix tap',
            'slug' => 'fix-tap-dash-test',
            'price' => 5000,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'title' => 'Done job',
            'status' => JobStatus::Completed,
            'publication_status' => JobPublicationStatus::Published,
            'completed_at' => now(),
        ]);

        Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'title' => 'Cancelled job',
            'status' => JobStatus::Cancelled,
            'publication_status' => JobPublicationStatus::Published,
            'completed_at' => now(),
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard/Index')
                ->where('metrics.completed_jobs', 1)
                ->where('metrics.total_jobs', 2)
            );
    }

    public function test_jobs_index_completed_filter_excludes_cancelled(): void
    {
        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $cat = ServiceCategory::query()->create([
            'name' => 'Electrical',
            'slug' => 'electrical-dash-test',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Wire socket',
            'slug' => 'wire-socket-dash-test',
            'price' => 5000,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'title' => 'Finished',
            'status' => JobStatus::Completed,
            'publication_status' => JobPublicationStatus::Published,
            'completed_at' => now(),
        ]);

        Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'title' => 'Called off',
            'status' => JobStatus::Cancelled,
            'publication_status' => JobPublicationStatus::Published,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.jobs.index', ['status' => 'completed']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('jobsPaginator.data', 1)
                ->where('jobsPaginator.data.0.primary_label', 'Finished')
            );
    }
}
