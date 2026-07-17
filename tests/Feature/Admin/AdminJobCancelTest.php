<?php

namespace Tests\Feature\Admin;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\UserType;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Models\Job;
use App\Models\Lga;
use App\Services\Admin\AdminJobCancellationService;
use App\Services\Admin\JobManualDispatchService;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminJobCancelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_can_cancel_dispatching_job(): void
    {
        $job = $this->createPublishedDispatchingJob();
        $admin = $this->operationsAdmin();

        app(AdminJobCancellationService::class)->cancelByAdmin($job, $admin, 'Ops test cancel');

        $job->refresh();
        $this->assertSame(JobStatus::Cancelled, $job->status);
        $this->assertNotNull($job->cancellation);
        $this->assertSame('admin', $job->cancellation->cancellation_party?->value);
    }

    public function test_stale_dispatch_command_cancels_old_dispatching_jobs(): void
    {
        $job = $this->createPublishedDispatchingJob();
        $job->forceFill(['updated_at' => now()->subHours(90)])->saveQuietly();

        Artisan::call('jobs:cancel-stale-dispatching');

        $job->refresh();
        $this->assertSame(JobStatus::Cancelled, $job->status);
        $this->assertSame('dispatch_timeout', $job->cancellation?->cancellation_reason_code?->value);
        $this->assertSame('system', $job->cancellation?->cancellation_party?->value);
    }
    public function test_admin_can_restore_cancelled_job_silently(): void
    {
        $job = $this->createPublishedDispatchingJob();
        $admin = $this->operationsAdmin();

        app(AdminJobCancellationService::class)->cancelByAdmin($job, $admin, 'Ops test cancel');
        $restored = app(AdminJobCancellationService::class)->restoreCancelledByAdmin($job, $admin, 'Restore due to mistake');

        $job->refresh();
        $this->assertSame(JobStatus::Dispatching, $job->status);
        $this->assertNull($job->cancellation);
        $this->assertSame($job->id, $restored->id);
    }

    public function test_admin_can_redispatch_pending_job_for_new_artisans(): void
    {
        $job = $this->createPublishedPendingJob();
        $admin = $this->operationsAdmin();

        $redispatched = app(JobManualDispatchService::class)->redispatch($job, $admin);

        $job->refresh();
        $this->assertSame(JobStatus::Dispatching, $job->status);
        $this->assertTrue($job->dispatches()->where('status', 'sent')->exists());
        $this->assertSame($job->id, $redispatched->id);
    }

    public function test_admin_can_redispatch_dispatching_job_for_new_artisans(): void
    {
        $job = $this->createPublishedDispatchingJob();
        $admin = $this->operationsAdmin();

        $redispatched = app(JobManualDispatchService::class)->redispatch($job, $admin);

        $job->refresh();
        $this->assertSame(JobStatus::Dispatching, $job->status);
        $this->assertTrue($job->dispatches()->where('status', 'sent')->exists());
        $this->assertSame($job->id, $redispatched->id);
    }

    private function createPublishedDispatchingJob(): Job
    {
        $country = Country::query()->create([
            'name' => 'Nigeria', 'code' => 'NG', 'phone_code' => '+234',
            'currency_code' => 'NGN', 'currency_symbol' => 'N', 'is_active' => true, 'sort_order' => 0,
        ]);
        $state = State::query()->create(['country_id' => $country->id, 'name' => 'Lagos', 'code' => 'LA', 'is_active' => true]);
        $lga = Lga::query()->create(['state_id' => $state->id, 'name' => 'Ikeja', 'is_active' => true]);
        $cat = ServiceCategory::query()->create(['name' => 'Plumbing', 'slug' => 'plumb-cancel', 'is_active' => true, 'sort_order' => 1]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Fix tap',
            'slug' => 'fix-tap',
            'price' => 5000,
            'avg_hours' => 1,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $artisan->id,
            'profile_status' => 'approved',
            'base_lga_id' => $lga->id,
            'base_state_id' => $lga->state_id,
            'is_available' => true,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'status' => 'active',
            'is_hidden_from_customers' => false,
            'is_primary' => true,
        ]);

        return Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'title' => 'Leaking tap',
            'status' => JobStatus::Dispatching,
            'publication_status' => JobPublicationStatus::Published,
            'description' => 'Kitchen tap leaking badly and needs urgent repair today.',
        ]);
    }

    private function createPublishedPendingJob(): Job
    {
        $country = Country::query()->create([
            'name' => 'Nigeria', 'code' => 'NG', 'phone_code' => '+234',
            'currency_code' => 'NGN', 'currency_symbol' => 'N', 'is_active' => true, 'sort_order' => 0,
        ]);
        $state = State::query()->create(['country_id' => $country->id, 'name' => 'Lagos', 'code' => 'LA', 'is_active' => true]);
        $lga = Lga::query()->create(['state_id' => $state->id, 'name' => 'Ikeja', 'is_active' => true]);
        $cat = ServiceCategory::query()->create(['name' => 'Plumbing', 'slug' => 'plumb-pending', 'is_active' => true, 'sort_order' => 2]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Fix sink',
            'slug' => 'fix-sink',
            'price' => 5000,
            'avg_hours' => 1,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $artisan->id,
            'profile_status' => 'approved',
            'base_lga_id' => $lga->id,
            'base_state_id' => $lga->state_id,
            'is_available' => true,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'status' => 'active',
            'is_hidden_from_customers' => false,
            'is_primary' => true,
        ]);

        return Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'title' => 'Sink is clogged',
            'status' => JobStatus::Pending,
            'publication_status' => JobPublicationStatus::Published,
            'description' => 'Need a plumber at home today.',
        ]);
    }

    private function operationsAdmin(): Admin
    {
        $admin = Admin::query()->create([
            'name' => 'Ops',
            'email' => 'ops-cancel@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('operations_admin');

        return $admin;
    }
}
