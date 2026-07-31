<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\RecurringPlanStatus;
use App\Enums\UserType;
use App\Models\Admin;
use App\Models\Country;
use App\Models\Job;
use App\Models\Lga;
use App\Models\PreBookingInquiry;
use App\Models\RecurringPlan;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use App\Models\UserLocation;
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

        $country = Country::query()->create([
            'name' => 'Nigeria', 'code' => 'NG', 'phone_code' => '+234',
            'currency_code' => 'NGN', 'currency_symbol' => 'N', 'is_active' => true, 'sort_order' => 0,
        ]);
        $state = State::query()->create([
            'country_id' => $country->id, 'name' => 'Lagos', 'code' => 'LA', 'is_active' => true,
        ]);
        $lga = Lga::query()->create(['state_id' => $state->id, 'name' => 'Ikeja', 'is_active' => true]);
        $location = UserLocation::query()->create([
            'user_id' => $customer->id,
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'label' => 'Home',
            'street_address' => '12 Demo Street',
            'is_default' => true,
        ]);
        $originalJob = Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'title' => 'Recurring source',
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'user_location_id' => $location->id,
            'street_address' => '12 Demo Street',
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Completed,
            'agreed_price' => 5000,
            'offered_price' => 5000,
            'scheduled_date' => '2026-05-10',
            'scheduled_time' => '09:00',
            'price_type' => 'fixed',
        ]);
        $plan = RecurringPlan::query()->create([
            'customer_id' => $customer->id,
            'original_job_id' => $originalJob->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'user_location_id' => $location->id,
            'street_address' => '12 Demo Street',
            'agreed_price' => 5000,
            'frequency' => 'weekly',
            'days_of_week' => [1],
            'preferred_time' => '09:00:00',
            'remind_before_days' => 1,
            'billing_frequency' => 'per_occurrence',
            'allow_artisan_replacement' => true,
            'status' => RecurringPlanStatus::PendingArtisan,
            'anchor_date' => '2026-05-10',
            'next_occurrence_date' => '2026-05-17',
        ]);
        $plan->forceFill(['created_at' => '2026-05-10 11:00:00', 'updated_at' => '2026-05-10 11:00:00'])->saveQuietly();

        $artisan = User::factory()->create(['user_type' => UserType::Artisan]);
        $preBooking = PreBookingInquiry::query()->create([
            'customer_id' => $customer->id,
            'artisan_id' => $artisan->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'status' => 'active',
            'customer_exchange_count' => 1,
            'artisan_reply_count' => 1,
            'last_activity_at' => now(),
            'expires_at' => now()->addDay(),
        ]);
        $preBooking->forceFill(['created_at' => '2026-05-10 12:30:00', 'updated_at' => '2026-05-10 12:30:00'])->saveQuietly();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.daily-review.index', ['month' => '2026-05', 'date' => '2026-05-10']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/DailyReview/Index')
                ->where('month', '2026-05')
                ->where('selected_date', '2026-05-10')
                ->where('selected_day.jobs', 2)
                ->where('selected_day.users_joined', 2)
                ->where('selected_day.pre_bookings', 1)
                ->where('selected_day.rebookings', 1)
                ->where('month_totals.rebookings', 1)
                ->where('month_totals.pre_bookings', 1)
                ->has('trend_series')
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

    #[Test]
    public function recurring_bookings_index_filters_by_created_date_range(): void
    {
        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();
        $country = Country::query()->create([
            'name' => 'Nigeria', 'code' => 'NG', 'phone_code' => '+234',
            'currency_code' => 'NGN', 'currency_symbol' => 'N', 'is_active' => true, 'sort_order' => 0,
        ]);
        $state = State::query()->create([
            'country_id' => $country->id, 'name' => 'Lagos', 'code' => 'LA', 'is_active' => true,
        ]);
        $lga = Lga::query()->create(['state_id' => $state->id, 'name' => 'Ikeja', 'is_active' => true]);
        $cat = ServiceCategory::query()->create(['name' => 'Test', 'slug' => 'test-cat-3', 'is_active' => true, 'sort_order' => 1]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Svc',
            'slug' => 'svc-3',
            'price' => 1000,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $location = UserLocation::query()->create([
            'user_id' => $customer->id,
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'label' => 'Home',
            'street_address' => '12 Demo Street',
            'is_default' => true,
        ]);
        $job = Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'title' => 'Source job',
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'user_location_id' => $location->id,
            'street_address' => '12 Demo Street',
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Completed,
            'agreed_price' => 1000,
            'offered_price' => 1000,
            'scheduled_date' => '2026-06-01',
            'scheduled_time' => '09:00',
            'price_type' => 'fixed',
        ]);

        $inRange = RecurringPlan::query()->create([
            'customer_id' => $customer->id,
            'original_job_id' => $job->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'user_location_id' => $location->id,
            'street_address' => '12 Demo Street',
            'agreed_price' => 1000,
            'frequency' => 'weekly',
            'days_of_week' => [1],
            'preferred_time' => '09:00:00',
            'remind_before_days' => 1,
            'billing_frequency' => 'per_occurrence',
            'allow_artisan_replacement' => true,
            'status' => RecurringPlanStatus::PendingArtisan,
            'anchor_date' => '2026-06-01',
            'next_occurrence_date' => '2026-06-08',
        ]);
        $inRange->forceFill(['created_at' => '2026-06-01 10:00:00', 'updated_at' => '2026-06-01 10:00:00'])->saveQuietly();

        $outOfRange = RecurringPlan::query()->create([
            'customer_id' => $customer->id,
            'original_job_id' => $job->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'user_location_id' => $location->id,
            'street_address' => '12 Demo Street',
            'agreed_price' => 1000,
            'frequency' => 'weekly',
            'days_of_week' => [1],
            'preferred_time' => '09:00:00',
            'remind_before_days' => 1,
            'billing_frequency' => 'per_occurrence',
            'allow_artisan_replacement' => true,
            'status' => RecurringPlanStatus::PendingArtisan,
            'anchor_date' => '2026-06-05',
            'next_occurrence_date' => '2026-06-12',
        ]);
        $outOfRange->forceFill(['created_at' => '2026-06-05 10:00:00', 'updated_at' => '2026-06-05 10:00:00'])->saveQuietly();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.collections.recurring.index', ['date_from' => '2026-06-01', 'date_to' => '2026-06-01']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('plansPaginator.data', 1)
                ->where('plansPaginator.data.0.uuid', $inRange->uuid)
            );
    }
}
