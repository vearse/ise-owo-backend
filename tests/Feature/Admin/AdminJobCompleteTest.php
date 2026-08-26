<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\UserType;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\Job;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\Admin\AdminJobCompletionService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AdminJobCompleteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_can_complete_in_progress_job(): void
    {
        $job = $this->createInProgressJob();
        $admin = $this->operationsAdmin();

        app(AdminJobCompletionService::class)->completeByAdmin($job, $admin, 'Ops forced complete');

        $job->refresh();
        $this->assertSame(JobStatus::Completed, $job->status);
        $this->assertNotNull($job->completed_at);
    }

    public function test_admin_complete_endpoint_marks_job_complete(): void
    {
        $job = $this->createInProgressJob();
        $admin = $this->operationsAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.jobs.complete', $job), ['note' => 'Done by ops'])
            ->assertRedirect(route('admin.jobs.show', $job));

        $job->refresh();
        $this->assertSame(JobStatus::Completed, $job->status);
    }

    private function createInProgressJob(): Job
    {
        $cat = ServiceCategory::query()->create([
            'name' => 'Plumbing',
            'slug' => 'plumb-complete',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Fix tap',
            'slug' => 'fix-tap-complete',
            'price' => 5000,
            'avg_hours' => 1,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan = User::factory()->create(['user_type' => UserType::Artisan]);
        ArtisanProfile::query()->create([
            'user_id' => $artisan->id,
            'profile_status' => 'approved',
            'is_available' => true,
        ]);

        return Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'artisan_id' => $artisan->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'title' => 'Leaking tap',
            'status' => JobStatus::InProgress,
            'publication_status' => JobPublicationStatus::Published,
            'agreed_price' => 5000,
            'description' => 'Kitchen tap leaking.',
        ]);
    }

    private function operationsAdmin(): Admin
    {
        $admin = Admin::query()->create([
            'name' => 'Ops',
            'email' => 'ops-complete@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('operations_admin');

        return $admin;
    }
}
