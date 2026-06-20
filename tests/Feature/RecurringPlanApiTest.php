<?php

namespace Tests\Feature;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\RecurringOccurrenceStatus;
use App\Enums\RecurringPlanStatus;
use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Models\Job;
use App\Models\Lga;
use App\Enums\RecurringPlanDispatchStatus;
use App\Models\RecurringOccurrence;
use App\Models\RecurringPlan;
use App\Models\RecurringPlanDispatch;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use App\Models\UserKyc;
use App\Models\UserLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RecurringPlanApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    /**
     * @return array{customer: User, job: Job}
     */
    private function customerWithCompletedJob(): array
    {
        $country = Country::query()->create([
            'name' => 'Nigeria', 'code' => 'NG', 'phone_code' => '+234',
            'currency_code' => 'NGN', 'currency_symbol' => 'N', 'is_active' => true, 'sort_order' => 0,
        ]);
        $state = State::query()->create([
            'country_id' => $country->id, 'name' => 'Lagos', 'code' => 'LA', 'is_active' => true,
        ]);
        $lga = Lga::query()->create(['state_id' => $state->id, 'name' => 'Ikeja', 'is_active' => true]);
        $cat = ServiceCategory::query()->create([
            'name' => 'Cleaning', 'slug' => 'cleaning-recurring-test', 'is_active' => true, 'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Deep cleaning',
            'slug' => 'deep-cleaning-recurring-test',
            'price' => 5000,
            'avg_hours' => 3,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $customer = User::factory()->create(['user_type' => UserType::User]);

        UserKyc::query()->create([
            'user_id' => $customer->id,
            'nin' => '12345678901',
            'nin_verified' => true,
            'nin_status' => 'verified',
            'kyc_status' => 'approved',
            'kyc_approved_at' => now(),
        ]);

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
            'title' => 'Deep cleaning',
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
            'completed_at' => now(),
            'agreed_price' => 5000,
            'offered_price' => 5000,
            'scheduled_date' => now()->toDateString(),
            'scheduled_time' => '09:00',
            'price_type' => 'fixed',
        ]);

        return ['customer' => $customer, 'job' => $job];
    }

    #[Test]
    public function cannot_create_plan_from_non_completed_job(): void
    {
        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob();
        $job->update(['status' => JobStatus::InProgress, 'completed_at' => null]);

        $response = $this->actingAs($customer)->postJson('/api/v1/recurring-plans', [
            'original_job_uuid' => $job->uuid,
            'frequency' => 'weekly',
            'days_of_week' => [1, 3],
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function customer_can_create_pause_and_resume_plan(): void
    {
        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob();

        $create = $this->actingAs($customer)->postJson('/api/v1/recurring-plans', [
            'original_job_uuid' => $job->uuid,
            'frequency' => 'weekly',
            'days_of_week' => [1, 5],
            'preferred_time' => '09:00',
            'billing_frequency' => 'per_occurrence',
        ]);

        $create->assertCreated();
        $uuid = $create->json('data.plan.uuid');
        $this->assertNotEmpty($uuid);
        $this->assertSame('pending_artisan', $create->json('data.plan.status'));

        $plan = RecurringPlan::query()->where('uuid', $uuid)->firstOrFail();
        $plan->update(['status' => RecurringPlanStatus::Active]);

        $pause = $this->actingAs($customer)->postJson("/api/v1/recurring-plans/{$uuid}/pause");
        $pause->assertOk();
        $this->assertSame('paused', $pause->json('data.plan.status'));

        $resume = $this->actingAs($customer)->postJson("/api/v1/recurring-plans/{$uuid}/resume");
        $resume->assertOk();
        $this->assertSame('active', $resume->json('data.plan.status'));
    }

    #[Test]
    public function confirm_occurrence_spawns_job(): void
    {
        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob();

        $artisan = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $artisan->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'base_lga_id' => $job->lga_id,
            'base_state_id' => $job->state_id,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $job->service_id,
            'service_category_id' => $job->service_category_id,
            'status' => 'active',
        ]);

        $plan = RecurringPlan::query()->create([
            'customer_id' => $customer->id,
            'original_job_id' => $job->id,
            'service_id' => $job->service_id,
            'service_category_id' => $job->service_category_id,
            'country_id' => $job->country_id,
            'state_id' => $job->state_id,
            'lga_id' => $job->lga_id,
            'user_location_id' => $job->user_location_id,
            'street_address' => $job->street_address,
            'agreed_price' => 5000,
            'frequency' => 'weekly',
            'days_of_week' => [1],
            'preferred_time' => '09:00:00',
            'remind_before_days' => 2,
            'billing_frequency' => 'per_occurrence',
            'status' => RecurringPlanStatus::Active,
            'anchor_date' => now()->toDateString(),
            'next_occurrence_date' => now()->addWeek()->toDateString(),
        ]);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'scheduled_for' => now()->addWeek()->toDateString(),
            'status' => RecurringOccurrenceStatus::PendingConfirmation,
            'notification_sent_at' => now(),
        ]);

        $response = $this->actingAs($customer)->postJson("/api/v1/recurring-occurrences/{$occurrence->id}/confirm");

        $response->assertOk();
        $this->assertNotEmpty($response->json('data.job_uuid'));

        $occurrence->refresh();
        $this->assertSame(RecurringOccurrenceStatus::Confirmed, $occurrence->status);
        $this->assertNotNull($occurrence->job_id);
    }

    #[Test]
    public function monthly_plan_accepts_up_to_ten_days_of_month(): void
    {
        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob();

        $response = $this->actingAs($customer)->postJson('/api/v1/recurring-plans', [
            'original_job_uuid' => $job->uuid,
            'frequency' => 'monthly',
            'days_of_month' => [1, 5, 10, 15, 20, 25, 28],
            'preferred_time' => '09:00',
        ]);

        $response->assertCreated();
        $this->assertSame([1, 5, 10, 15, 20, 25, 28], $response->json('data.plan.days_of_month'));
    }

    #[Test]
    public function artisan_can_accept_pending_recurring_plan(): void
    {
        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob();

        $artisan = User::factory()->create(['user_type' => UserType::Artisan]);
        $job->update(['artisan_id' => $artisan->id]);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $artisan->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'base_lga_id' => $job->lga_id,
            'base_state_id' => $job->state_id,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $job->service_id,
            'service_category_id' => $job->service_category_id,
            'status' => 'active',
        ]);

        $create = $this->actingAs($customer)->postJson('/api/v1/recurring-plans', [
            'original_job_uuid' => $job->uuid,
            'frequency' => 'weekly',
            'days_of_week' => [1, 3],
            'preferred_time' => '09:00',
            'preferred_artisan_id' => $artisan->id,
        ]);

        $create->assertCreated();
        $uuid = $create->json('data.plan.uuid');

        $accept = $this->actingAs($artisan)->postJson("/api/v1/artisan/recurring-plans/{$uuid}/accept");
        $accept->assertOk();
        $this->assertSame('active', $accept->json('data.plan.status'));

        $this->assertDatabaseHas('recurring_plan_dispatches', [
            'recurring_plan_id' => RecurringPlan::query()->where('uuid', $uuid)->value('id'),
            'artisan_id' => $artisan->id,
            'status' => RecurringPlanDispatchStatus::Accepted->value,
        ]);
    }
}
