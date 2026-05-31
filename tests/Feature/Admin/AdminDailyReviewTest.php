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
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AdminDailyReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    #[Test]
    public function daily_review_aggregates_jobs_and_signups_for_month(): void
    {
        Carbon::setTestNow('2026-05-15 12:00:00');

        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();
        $cat = ServiceCategory::query()->create(['name' => 'Test', 'slug' => 'test-cat', 'is_active' => true, 'sort_order' => 1]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Svc',
            'slug' => 'svc',
            'price' => 1000,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $customer = User::factory()->create(['user_type' => UserType::User]);

        $jobA = Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'title' => 'Job A',
            'status' => JobStatus::Pending,
            'publication_status' => JobPublicationStatus::Published,
        ]);
        $jobA->forceFill(['created_at' => '2026-05-10 09:00:00', 'updated_at' => '2026-05-10 09:00:00'])->saveQuietly();

        $jobB = Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'title' => 'Job B',
            'status' => JobStatus::Pending,
            'publication_status' => JobPublicationStatus::Published,
        ]);
        $jobB->forceFill(['created_at' => '2026-05-10 14:00:00', 'updated_at' => '2026-05-10 14:00:00'])->saveQuietly();

        $u1 = User::factory()->create(['user_type' => UserType::User]);
        $u1->forceFill(['created_at' => '2026-05-10 08:00:00', 'updated_at' => '2026-05-10 08:00:00'])->saveQuietly();
        $u2 = User::factory()->create(['user_type' => UserType::Artisan]);
        $u2->forceFill(['created_at' => '2026-05-10 10:00:00', 'updated_at' => '2026-05-10 10:00:00'])->saveQuietly();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.daily-review.index', ['month' => '2026-05', 'date' => '2026-05-10']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/DailyReview/Index')
                ->where('month', '2026-05')
                ->where('selected_date', '2026-05-10')
                ->where('selected_day.jobs', 2)
                ->where('selected_day.users_joined', 2)
            );

        Carbon::setTestNow();
    }

    #[Test]
    public function jobs_index_filters_by_created_date_range(): void
    {
        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();
        $cat = ServiceCategory::query()->create(['name' => 'Test', 'slug' => 'test-cat-2', 'is_active' => true, 'sort_order' => 1]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Svc',
            'slug' => 'svc-2',
            'price' => 1000,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $customer = User::factory()->create(['user_type' => UserType::User]);

        $inRange = Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'title' => 'In range',
            'status' => JobStatus::Pending,
            'publication_status' => JobPublicationStatus::Published,
        ]);
        $inRange->forceFill(['created_at' => '2026-06-01 10:00:00', 'updated_at' => '2026-06-01 10:00:00'])->saveQuietly();

        $outOfRange = Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'title' => 'Out of range',
            'status' => JobStatus::Pending,
            'publication_status' => JobPublicationStatus::Published,
        ]);
        $outOfRange->forceFill(['created_at' => '2026-06-05 10:00:00', 'updated_at' => '2026-06-05 10:00:00'])->saveQuietly();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.jobs.index', ['date_from' => '2026-06-01', 'date_to' => '2026-06-01']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('jobsPaginator.data', 1)
                ->where('jobsPaginator.data.0.primary_label', 'In range')
            );
    }
}
