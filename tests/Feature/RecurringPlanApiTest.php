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
use App\Services\Recurring\RecurringPlanService;
use App\Services\Recurring\RecurringScheduleProcessor;
use Carbon\Carbon;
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

        $wallet = app(\App\Services\Wallet\WalletProvisioner::class)->forUser($customer);
        app(\App\Services\Wallet\WalletLedgerService::class)->creditAvailable(
            wallet: $wallet,
            amountKobo: 5_000_000,
            type: \App\Enums\WalletTransactionType::TopUp,
            idempotencyKey: 'test:recurring:seed:'.$customer->id,
        );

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

    /**
     * @return array{customer: User, job: Job, artisan: User}
     */
    private function activePlanFixtures(): array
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

        return ['customer' => $customer, 'job' => $job, 'artisan' => $artisan];
    }

    private function createActivePlan(User $customer, Job $job, User $artisan, array $overrides = []): RecurringPlan
    {
        return RecurringPlan::query()->create(array_merge([
            'customer_id' => $customer->id,
            'original_job_id' => $job->id,
            'service_id' => $job->service_id,
            'service_category_id' => $job->service_category_id,
            'preferred_artisan_id' => $artisan->id,
            'country_id' => $job->country_id,
            'state_id' => $job->state_id,
            'lga_id' => $job->lga_id,
            'user_location_id' => $job->user_location_id,
            'street_address' => $job->street_address,
            'agreed_price' => 5000,
            'frequency' => 'weekly',
            'days_of_week' => [1],
            'preferred_time' => '09:00:00',
            'remind_before_days' => 1,
            'billing_frequency' => 'per_occurrence',
            'allow_artisan_replacement' => true,
            'status' => RecurringPlanStatus::Active,
            'anchor_date' => now()->toDateString(),
            'next_occurrence_date' => now()->addDay()->toDateString(),
        ], $overrides));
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
        Carbon::setTestNow('2026-06-20 06:00:00');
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
            'preferred_artisan_id' => $artisan->id,
            'anchor_date' => '2026-06-20',
            'next_occurrence_date' => '2026-06-20',
        ]);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'scheduled_for' => '2026-06-20',
            'status' => RecurringOccurrenceStatus::PendingConfirmation,
            'notification_sent_at' => now(),
        ]);

        $response = $this->actingAs($customer)->postJson("/api/v1/recurring-occurrences/{$occurrence->id}/confirm");

        $response->assertOk();
        $this->assertNotEmpty($response->json('data.job_uuid'));

        $occurrence->refresh();
        $this->assertSame(RecurringOccurrenceStatus::Confirmed, $occurrence->status);
        $this->assertNotNull($occurrence->job_id);

        Carbon::setTestNow();
    }

    #[Test]
    public function confirm_occurrence_is_idempotent_when_already_booked(): void
    {
        Carbon::setTestNow('2026-06-20 06:00:00');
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
            'preferred_artisan_id' => $artisan->id,
            'anchor_date' => '2026-06-20',
            'next_occurrence_date' => '2026-06-20',
        ]);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'scheduled_for' => '2026-06-20',
            'status' => RecurringOccurrenceStatus::PendingConfirmation,
            'notification_sent_at' => now(),
        ]);

        $first = $this->actingAs($customer)->postJson("/api/v1/recurring-occurrences/{$occurrence->id}/confirm");
        $first->assertOk();
        $firstJobUuid = $first->json('data.job_uuid');

        $second = $this->actingAs($customer)->postJson("/api/v1/recurring-occurrences/{$occurrence->id}/confirm");
        $second->assertOk();
        $this->assertSame($firstJobUuid, $second->json('data.job_uuid'));
        $this->assertSame(1, Job::query()->where('recurring_plan_id', $plan->id)->count());

        Carbon::setTestNow();
    }

    #[Test]
    public function recurring_spawn_job_allows_chat_during_visit_window(): void
    {
        Carbon::setTestNow('2026-06-20 06:00:00');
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
            'preferred_artisan_id' => $artisan->id,
            'anchor_date' => '2026-06-20',
            'next_occurrence_date' => '2026-06-20',
        ]);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'scheduled_for' => '2026-06-20',
            'status' => RecurringOccurrenceStatus::PendingConfirmation,
            'notification_sent_at' => now(),
        ]);

        $confirm = $this->actingAs($customer)->postJson("/api/v1/recurring-occurrences/{$occurrence->id}/confirm");
        $confirm->assertOk();
        $spawnJobUuid = $confirm->json('data.job_uuid');

        $this->actingAs($customer)
            ->getJson("/api/v1/jobs/{$spawnJobUuid}")
            ->assertOk()
            ->assertJsonPath('data.chat_available', true)
            ->assertJsonPath('data.recurring_plan_id', $plan->id);

        $this->actingAs($customer)
            ->getJson("/api/v1/jobs/{$spawnJobUuid}/conversation")
            ->assertOk()
            ->assertJsonPath('data.job_uuid', $spawnJobUuid);

        Carbon::setTestNow();
    }

    #[Test]
    public function confirm_occurrence_rejected_outside_visit_window(): void
    {
        Carbon::setTestNow('2026-06-19 10:00:00');
        ['customer' => $customer, 'job' => $job, 'artisan' => $artisan] = $this->activePlanFixtures();
        $plan = $this->createActivePlan($customer, $job, $artisan, [
            'next_occurrence_date' => '2026-06-20',
            'anchor_date' => '2026-06-20',
        ]);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'scheduled_for' => '2026-06-20',
            'status' => RecurringOccurrenceStatus::PendingConfirmation,
        ]);

        $response = $this->actingAs($customer)->postJson("/api/v1/recurring-occurrences/{$occurrence->id}/confirm");
        $response->assertStatus(422);

        Carbon::setTestNow();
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

    #[Test]
    public function artisan_decline_requires_reason_and_customer_can_redispatch(): void
    {
        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob();

        $artisan = User::factory()->create(['user_type' => UserType::Artisan, 'name' => 'Declining Artisan']);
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
            'allow_artisan_replacement' => false,
        ]);

        $create->assertCreated();
        $uuid = $create->json('data.plan.uuid');

        $this->actingAs($artisan)->postJson("/api/v1/artisan/recurring-plans/{$uuid}/decline", [])
            ->assertStatus(422);

        $decline = $this->actingAs($artisan)->postJson("/api/v1/artisan/recurring-plans/{$uuid}/decline", [
            'reason' => 'Schedule conflict this month',
        ]);
        $decline->assertOk();

        $this->assertDatabaseHas('recurring_plan_dispatches', [
            'recurring_plan_id' => RecurringPlan::query()->where('uuid', $uuid)->value('id'),
            'artisan_id' => $artisan->id,
            'status' => RecurringPlanDispatchStatus::Rejected->value,
            'rejection_reason' => 'Schedule conflict this month',
        ]);

        $show = $this->actingAs($customer)->getJson("/api/v1/recurring-plans/{$uuid}");
        $show->assertOk();
        $show->assertJsonPath('data.plan.artisan_declined', true);
        $show->assertJsonPath('data.plan.can_redispatch', true);
        $show->assertJsonPath('data.plan.declined_artisan_name', 'Declining Artisan');

        $replacementArtisan = User::factory()->create(['user_type' => UserType::Artisan]);
        $replacementProfile = ArtisanProfile::query()->create([
            'user_id' => $replacementArtisan->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'base_lga_id' => $job->lga_id,
            'base_state_id' => $job->state_id,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $replacementProfile->id,
            'service_id' => $job->service_id,
            'service_category_id' => $job->service_category_id,
            'status' => 'active',
        ]);

        $redispatch = $this->actingAs($customer)->postJson("/api/v1/recurring-plans/{$uuid}/redispatch");
        $redispatch->assertOk();
        $this->assertDatabaseHas('recurring_plan_dispatches', [
            'recurring_plan_id' => RecurringPlan::query()->where('uuid', $uuid)->value('id'),
            'artisan_id' => $replacementArtisan->id,
            'status' => RecurringPlanDispatchStatus::Sent->value,
        ]);
    }

    #[Test]
    public function pending_plan_hides_occurrences_for_customer(): void
    {
        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob();

        $create = $this->actingAs($customer)->postJson('/api/v1/recurring-plans', [
            'original_job_uuid' => $job->uuid,
            'frequency' => 'weekly',
            'days_of_week' => [1],
            'preferred_time' => '09:00',
        ]);

        $create->assertCreated();
        $uuid = $create->json('data.plan.uuid');
        $this->assertSame('pending_artisan', $create->json('data.plan.status'));

        RecurringOccurrence::query()->create([
            'recurring_plan_id' => RecurringPlan::query()->where('uuid', $uuid)->value('id'),
            'scheduled_for' => now()->addWeek()->toDateString(),
            'status' => RecurringOccurrenceStatus::PendingConfirmation,
        ]);

        $show = $this->actingAs($customer)->getJson("/api/v1/recurring-plans/{$uuid}");
        $show->assertOk();
        $this->assertSame([], $show->json('data.plan.occurrences'));
        $this->assertSame('Pending', $show->json('data.plan.status_label'));
    }

    #[Test]
    public function break_occurrence_spawns_next_pending_row(): void
    {
        Carbon::setTestNow('2026-06-08 10:00:00');
        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob();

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
            'anchor_date' => '2026-06-09',
            'next_occurrence_date' => '2026-06-09',
        ]);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'scheduled_for' => '2026-06-09',
            'status' => RecurringOccurrenceStatus::PendingConfirmation,
        ]);

        $beforeCount = RecurringOccurrence::query()->where('recurring_plan_id', $plan->id)->count();

        $response = $this->actingAs($customer)->postJson("/api/v1/recurring-occurrences/{$occurrence->id}/break");
        $response->assertOk();

        $this->assertSame($beforeCount + 1, RecurringOccurrence::query()->where('recurring_plan_id', $plan->id)->count());
        $occurrence->refresh();
        $this->assertSame(RecurringOccurrenceStatus::Skipped, $occurrence->status);

        Carbon::setTestNow();
    }

    #[Test]
    public function customer_can_break_confirmed_occurrence_before_three_hours(): void
    {
        Carbon::setTestNow('2026-06-15 10:00:00');
        ['customer' => $customer, 'job' => $job, 'artisan' => $artisan] = $this->activePlanFixtures();
        $plan = $this->createActivePlan($customer, $job, $artisan);

        $spawnedJob = Job::query()->create([
            'title' => 'Recurring visit',
            'customer_id' => $customer->id,
            'artisan_id' => $artisan->id,
            'service_id' => $job->service_id,
            'service_category_id' => $job->service_category_id,
            'country_id' => $job->country_id,
            'state_id' => $job->state_id,
            'lga_id' => $job->lga_id,
            'user_location_id' => $job->user_location_id,
            'street_address' => $job->street_address,
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Accepted,
            'agreed_price' => 5000,
            'offered_price' => 5000,
            'scheduled_date' => '2026-06-16',
            'scheduled_time' => '09:00',
            'price_type' => 'fixed',
            'recurring_plan_id' => $plan->id,
        ]);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'scheduled_for' => '2026-06-16',
            'status' => RecurringOccurrenceStatus::Confirmed,
            'job_id' => $spawnedJob->id,
            'confirmed_at' => now(),
            'auto_confirmed' => true,
        ]);
        $plan->update(['next_occurrence_date' => '2026-06-23', 'total_occurrences' => 1]);

        $response = $this->actingAs($customer)->postJson("/api/v1/recurring-occurrences/{$occurrence->id}/break");
        $response->assertOk();

        $occurrence->refresh();
        $spawnedJob->refresh();
        $this->assertSame(RecurringOccurrenceStatus::Skipped, $occurrence->status);
        $this->assertSame(JobStatus::Cancelled, $spawnedJob->status);

        Carbon::setTestNow();
    }

    #[Test]
    public function artisan_can_mark_unavailable_on_auto_booked_occurrence(): void
    {
        Carbon::setTestNow('2026-06-15 10:00:00');
        ['customer' => $customer, 'job' => $job, 'artisan' => $artisan] = $this->activePlanFixtures();
        $plan = $this->createActivePlan($customer, $job, $artisan);

        $spawnedJob = Job::query()->create([
            'title' => 'Recurring visit',
            'customer_id' => $customer->id,
            'artisan_id' => $artisan->id,
            'service_id' => $job->service_id,
            'service_category_id' => $job->service_category_id,
            'country_id' => $job->country_id,
            'state_id' => $job->state_id,
            'lga_id' => $job->lga_id,
            'user_location_id' => $job->user_location_id,
            'street_address' => $job->street_address,
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Accepted,
            'agreed_price' => 5000,
            'offered_price' => 5000,
            'scheduled_date' => '2026-06-16',
            'scheduled_time' => '09:00',
            'price_type' => 'fixed',
            'recurring_plan_id' => $plan->id,
        ]);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'scheduled_for' => '2026-06-16',
            'status' => RecurringOccurrenceStatus::Confirmed,
            'job_id' => $spawnedJob->id,
            'confirmed_at' => now(),
            'auto_confirmed' => true,
        ]);
        $plan->update(['next_occurrence_date' => '2026-06-23', 'total_occurrences' => 1]);

        $response = $this->actingAs($artisan)->postJson("/api/v1/artisan/recurring-occurrences/{$occurrence->id}/mark-unavailable");
        $response->assertOk();

        $occurrence->refresh();
        $spawnedJob->refresh();
        $this->assertSame(RecurringOccurrenceStatus::Skipped, $occurrence->status);
        $this->assertSame(JobStatus::Cancelled, $spawnedJob->status);

        Carbon::setTestNow();
    }

    #[Test]
    public function processor_auto_books_day_before_visit(): void
    {
        Carbon::setTestNow('2026-06-15 06:00:00');
        ['customer' => $customer, 'job' => $job, 'artisan' => $artisan] = $this->activePlanFixtures();
        $plan = $this->createActivePlan($customer, $job, $artisan, ['auto_confirm' => false]);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'scheduled_for' => '2026-06-16',
            'status' => RecurringOccurrenceStatus::PendingConfirmation,
            'notification_sent_at' => now(),
        ]);

        app(RecurringScheduleProcessor::class)->run(Carbon::parse('2026-06-15'));

        $occurrence->refresh();
        $this->assertSame(RecurringOccurrenceStatus::Confirmed, $occurrence->status);
        $this->assertNotNull($occurrence->job_id);

        Carbon::setTestNow();
    }

    #[Test]
    public function continue_with_replacement_dispatches_pool_and_excludes_stopped_artisan(): void
    {
        ['customer' => $customer, 'job' => $job, 'artisan' => $stoppedArtisan] = $this->activePlanFixtures();

        $replacementArtisan = User::factory()->create(['user_type' => UserType::Artisan]);
        $replacementProfile = ArtisanProfile::query()->create([
            'user_id' => $replacementArtisan->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'base_lga_id' => $job->lga_id,
            'base_state_id' => $job->state_id,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $replacementProfile->id,
            'service_id' => $job->service_id,
            'service_category_id' => $job->service_category_id,
            'status' => 'active',
        ]);

        $plan = $this->createActivePlan($customer, $job, $stoppedArtisan);
        $plan->update([
            'status' => RecurringPlanStatus::StoppedByArtisan,
            'stopped_reason' => 'Relocating out of service area for a while.',
        ]);

        $response = $this->actingAs($customer)->postJson("/api/v1/recurring-plans/{$plan->uuid}/continue-with-replacement");
        $response->assertOk();

        $clone = RecurringPlan::query()->where('replaced_from_plan_id', $plan->id)->firstOrFail();
        $this->assertNull($clone->preferred_artisan_id);
        $this->assertTrue($clone->allow_artisan_replacement);
        $this->assertSame(RecurringPlanStatus::PendingArtisan, $clone->status);
        $this->assertSame(RecurringPlanStatus::Cancelled, $plan->fresh()->status);

        $this->assertDatabaseMissing('recurring_plan_dispatches', [
            'recurring_plan_id' => $clone->id,
            'artisan_id' => $stoppedArtisan->id,
            'status' => RecurringPlanDispatchStatus::Sent->value,
        ]);
        $this->assertDatabaseHas('recurring_plan_dispatches', [
            'recurring_plan_id' => $clone->id,
            'artisan_id' => $replacementArtisan->id,
            'status' => RecurringPlanDispatchStatus::Sent->value,
        ]);
    }

    #[Test]
    public function continue_with_replacement_returns_422_when_no_artisans_available(): void
    {
        ['customer' => $customer, 'job' => $job, 'artisan' => $stoppedArtisan] = $this->activePlanFixtures();

        $plan = $this->createActivePlan($customer, $job, $stoppedArtisan);
        $plan->update([
            'status' => RecurringPlanStatus::StoppedByArtisan,
            'stopped_reason' => 'Need to pause this recurring schedule for now.',
        ]);

        $response = $this->actingAs($customer)->postJson("/api/v1/recurring-plans/{$plan->uuid}/continue-with-replacement");
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['plan']);
        $this->assertSame(0, RecurringPlan::query()->where('replaced_from_plan_id', $plan->id)->count());
    }

    #[Test]
    public function break_on_pending_occurrence_schedules_next_visit(): void
    {
        Carbon::setTestNow('2026-06-08 10:00:00');
        ['customer' => $customer, 'job' => $job, 'artisan' => $artisan] = $this->activePlanFixtures();
        $plan = $this->createActivePlan($customer, $job, $artisan, [
            'frequency' => 'weekly',
            'days_of_week' => [1],
            'anchor_date' => '2026-06-09',
            'next_occurrence_date' => '2026-06-09',
        ]);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'scheduled_for' => '2026-06-09',
            'status' => RecurringOccurrenceStatus::PendingConfirmation,
        ]);

        $response = $this->actingAs($customer)->postJson("/api/v1/recurring-occurrences/{$occurrence->id}/break");
        $response->assertOk();

        $plan->refresh();
        $occurrence->refresh();
        $this->assertSame(RecurringOccurrenceStatus::Skipped, $occurrence->status);
        $this->assertNotNull($plan->next_occurrence_date);

        $nextOccurrence = RecurringOccurrence::query()
            ->where('recurring_plan_id', $plan->id)
            ->where('id', '!=', $occurrence->id)
            ->where('status', RecurringOccurrenceStatus::Confirmed)
            ->orderBy('scheduled_for')
            ->first();

        $this->assertNotNull($nextOccurrence);
        $this->assertNotNull($nextOccurrence->job_id);

        Carbon::setTestNow();
    }

    #[Test]
    public function artisan_mark_complete_and_customer_confirm_complete_flow(): void
    {
        Carbon::setTestNow('2026-06-16 06:30:00');
        ['customer' => $customer, 'job' => $job, 'artisan' => $artisan] = $this->activePlanFixtures();
        $plan = $this->createActivePlan($customer, $job, $artisan);

        $spawnedJob = Job::query()->create([
            'title' => 'Recurring visit',
            'customer_id' => $customer->id,
            'artisan_id' => $artisan->id,
            'service_id' => $job->service_id,
            'service_category_id' => $job->service_category_id,
            'country_id' => $job->country_id,
            'state_id' => $job->state_id,
            'lga_id' => $job->lga_id,
            'user_location_id' => $job->user_location_id,
            'street_address' => $job->street_address,
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::InProgress,
            'agreed_price' => 5000,
            'offered_price' => 5000,
            'scheduled_date' => '2026-06-16',
            'scheduled_time' => '09:00',
            'price_type' => 'fixed',
            'recurring_plan_id' => $plan->id,
        ]);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'scheduled_for' => '2026-06-16',
            'status' => RecurringOccurrenceStatus::Confirmed,
            'job_id' => $spawnedJob->id,
            'confirmed_at' => now()->subDay(),
        ]);

        $markComplete = $this->actingAs($artisan)->postJson("/api/v1/artisan/recurring-occurrences/{$occurrence->id}/mark-complete");
        $markComplete->assertOk();
        $occurrence->refresh();
        $this->assertSame(RecurringOccurrenceStatus::AwaitingCustomerCompletion, $occurrence->status);
        $this->assertNotNull($occurrence->artisan_marked_complete_at);

        $confirmComplete = $this->actingAs($customer)->postJson("/api/v1/recurring-occurrences/{$occurrence->id}/confirm-complete");
        $confirmComplete->assertOk();
        $occurrence->refresh();
        $spawnedJob->refresh();
        $this->assertSame(RecurringOccurrenceStatus::Completed, $occurrence->status);
        $this->assertSame(JobStatus::Completed, $spawnedJob->status);

        Carbon::setTestNow();
    }

    #[Test]
    public function artisan_can_mark_complete_six_hours_after_scheduled_time(): void
    {
        Carbon::setTestNow('2026-06-16 15:00:00');
        ['customer' => $customer, 'job' => $job, 'artisan' => $artisan] = $this->activePlanFixtures();
        $plan = $this->createActivePlan($customer, $job, $artisan);

        $spawnedJob = Job::query()->create([
            'title' => 'Recurring visit',
            'customer_id' => $customer->id,
            'artisan_id' => $artisan->id,
            'service_id' => $job->service_id,
            'service_category_id' => $job->service_category_id,
            'country_id' => $job->country_id,
            'state_id' => $job->state_id,
            'lga_id' => $job->lga_id,
            'user_location_id' => $job->user_location_id,
            'street_address' => $job->street_address,
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::InProgress,
            'agreed_price' => 5000,
            'offered_price' => 5000,
            'scheduled_date' => '2026-06-16',
            'scheduled_time' => '09:00',
            'price_type' => 'fixed',
            'recurring_plan_id' => $plan->id,
        ]);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'scheduled_for' => '2026-06-16',
            'status' => RecurringOccurrenceStatus::Confirmed,
            'job_id' => $spawnedJob->id,
            'confirmed_at' => now()->subDay(),
        ]);

        $this->actingAs($artisan)->postJson("/api/v1/artisan/recurring-occurrences/{$occurrence->id}/mark-complete")
            ->assertOk();

        Carbon::setTestNow();
    }

    #[Test]
    public function artisan_cannot_mark_complete_thirteen_hours_after_scheduled_time(): void
    {
        Carbon::setTestNow('2026-06-16 22:01:00');
        ['customer' => $customer, 'job' => $job, 'artisan' => $artisan] = $this->activePlanFixtures();
        $plan = $this->createActivePlan($customer, $job, $artisan);

        $spawnedJob = Job::query()->create([
            'title' => 'Recurring visit',
            'customer_id' => $customer->id,
            'artisan_id' => $artisan->id,
            'service_id' => $job->service_id,
            'service_category_id' => $job->service_category_id,
            'country_id' => $job->country_id,
            'state_id' => $job->state_id,
            'lga_id' => $job->lga_id,
            'user_location_id' => $job->user_location_id,
            'street_address' => $job->street_address,
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::InProgress,
            'agreed_price' => 5000,
            'offered_price' => 5000,
            'scheduled_date' => '2026-06-16',
            'scheduled_time' => '09:00',
            'price_type' => 'fixed',
            'recurring_plan_id' => $plan->id,
        ]);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'scheduled_for' => '2026-06-16',
            'status' => RecurringOccurrenceStatus::Confirmed,
            'job_id' => $spawnedJob->id,
            'confirmed_at' => now()->subDay(),
        ]);

        $this->actingAs($artisan)->postJson("/api/v1/artisan/recurring-occurrences/{$occurrence->id}/mark-complete")
            ->assertStatus(422);

        Carbon::setTestNow();
    }

    #[Test]
    public function ensure_upcoming_occurrence_auto_books_when_artisan_assigned(): void
    {
        $visitDate = now()->addDays(3)->toDateString();
        ['customer' => $customer, 'job' => $job, 'artisan' => $artisan] = $this->activePlanFixtures();
        $plan = $this->createActivePlan($customer, $job, $artisan, [
            'next_occurrence_date' => $visitDate,
            'anchor_date' => $visitDate,
        ]);

        app(RecurringPlanService::class)->ensureUpcomingOccurrence($plan);

        $occurrence = RecurringOccurrence::query()
            ->where('recurring_plan_id', $plan->id)
            ->whereDate('scheduled_for', $visitDate)
            ->firstOrFail();

        $this->assertSame(RecurringOccurrenceStatus::Confirmed, $occurrence->status);
        $this->assertNotNull($occurrence->job_id);
        $this->assertTrue($occurrence->auto_confirmed);
    }

    #[Test]
    public function show_auto_books_pending_occurrence_when_artisan_assigned(): void
    {
        $visitDate = now()->addDays(3)->toDateString();
        ['customer' => $customer, 'job' => $job, 'artisan' => $artisan] = $this->activePlanFixtures();
        $plan = $this->createActivePlan($customer, $job, $artisan, [
            'next_occurrence_date' => $visitDate,
            'anchor_date' => $visitDate,
        ]);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'scheduled_for' => $visitDate,
            'status' => RecurringOccurrenceStatus::PendingConfirmation,
        ]);

        $show = $this->actingAs($customer)->getJson("/api/v1/recurring-plans/{$plan->uuid}");
        $show->assertOk();

        $payload = collect($show->json('data.plan.occurrences'))->firstWhere('id', $occurrence->id);
        $this->assertSame('confirmed', $payload['status']);
        $this->assertNotNull($payload['job_uuid']);
    }

    #[Test]
    public function pending_occurrence_in_outcome_window_exposes_confirm_actions(): void
    {
        Carbon::setTestNow('2026-06-20 10:00:00');
        ['customer' => $customer, 'job' => $job, 'artisan' => $artisan] = $this->activePlanFixtures();
        $plan = $this->createActivePlan($customer, $job, $artisan);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'scheduled_for' => '2026-06-20',
            'status' => RecurringOccurrenceStatus::Confirmed,
            'job_id' => Job::query()->create([
                'title' => 'Recurring visit',
                'customer_id' => $customer->id,
                'artisan_id' => $artisan->id,
                'service_id' => $job->service_id,
                'service_category_id' => $job->service_category_id,
                'country_id' => $job->country_id,
                'state_id' => $job->state_id,
                'lga_id' => $job->lga_id,
                'user_location_id' => $job->user_location_id,
                'street_address' => $job->street_address,
                'publication_status' => JobPublicationStatus::Published,
                'status' => JobStatus::InProgress,
                'agreed_price' => 5000,
                'offered_price' => 5000,
                'scheduled_date' => '2026-06-20',
                'scheduled_time' => '09:00',
                'price_type' => 'fixed',
                'recurring_plan_id' => $plan->id,
            ])->id,
            'confirmed_at' => now()->subDay(),
        ]);

        $show = $this->actingAs($customer)->getJson("/api/v1/recurring-plans/{$plan->uuid}");
        $show->assertOk();

        $payload = collect($show->json('data.plan.occurrences'))->firstWhere('id', $occurrence->id);
        $this->assertSame('confirmed', $payload['status']);
        $this->assertTrue($payload['visit_outcome_window_open']);
        $this->assertTrue($payload['can_confirm_complete']);
        $this->assertTrue($payload['can_report_not_satisfied']);

        Carbon::setTestNow();
    }

    #[Test]
    public function artisan_can_pause_and_resume_active_plan(): void
    {
        ['customer' => $customer, 'job' => $job, 'artisan' => $artisan] = $this->activePlanFixtures();
        $plan = $this->createActivePlan($customer, $job, $artisan);

        $pause = $this->actingAs($artisan)->postJson("/api/v1/artisan/recurring-plans/{$plan->uuid}/pause");
        $pause->assertOk();
        $this->assertSame('paused', $pause->json('data.plan.status'));

        $resume = $this->actingAs($artisan)->postJson("/api/v1/artisan/recurring-plans/{$plan->uuid}/resume");
        $resume->assertOk();
        $this->assertSame('active', $resume->json('data.plan.status'));
    }

    #[Test]
    public function artisan_can_request_stop_and_customer_sees_pending_request(): void
    {
        ['customer' => $customer, 'job' => $job, 'artisan' => $artisan] = $this->activePlanFixtures();
        $plan = $this->createActivePlan($customer, $job, $artisan);

        $occurrenceIds = collect([1, 2])->map(function (int $offset) use ($plan, $customer, $job) {
            return RecurringOccurrence::query()->create([
                'recurring_plan_id' => $plan->id,
                'scheduled_for' => now()->addDays($offset)->toDateString(),
                'status' => RecurringOccurrenceStatus::PendingConfirmation,
                'job_id' => Job::query()->create([
                    'title' => 'Recurring visit',
                    'customer_id' => $customer->id,
                    'service_id' => $job->service_id,
                    'service_category_id' => $job->service_category_id,
                    'country_id' => $job->country_id,
                    'state_id' => $job->state_id,
                    'lga_id' => $job->lga_id,
                    'user_location_id' => $job->user_location_id,
                    'street_address' => $job->street_address,
                    'publication_status' => JobPublicationStatus::Published,
                    'status' => JobStatus::Accepted,
                    'agreed_price' => 5000,
                    'offered_price' => 5000,
                    'scheduled_date' => now()->addDays($offset)->toDateString(),
                    'scheduled_time' => '09:00',
                    'price_type' => 'fixed',
                    'recurring_plan_id' => $plan->id,
                ])->id,
            ])->id;
        });

        foreach ($occurrenceIds as $occurrenceId) {
            \App\Models\RecurringArtisanUnavailabilityLog::query()->create([
                'recurring_plan_id' => $plan->id,
                'recurring_occurrence_id' => $occurrenceId,
                'artisan_id' => $artisan->id,
                'action_type' => 'unavailable',
                'actor_user_id' => $artisan->id,
                'marked_at' => now(),
            ]);
        }

        $response = $this->actingAs($artisan)->postJson("/api/v1/artisan/recurring-plans/{$plan->uuid}/stop", [
            'note' => 'Moving out of the area soon.',
        ]);
        $response->assertOk();
        $this->assertSame('active', $response->json('data.plan.status'));
        $this->assertTrue($response->json('data.plan.has_pending_stop_request'));

        $plan->refresh();
        $this->assertNotNull($plan->stop_requested_at);
        $this->assertSame('Moving out of the area soon.', $plan->stop_request_note);

        $show = $this->actingAs($customer)->getJson("/api/v1/recurring-plans/{$plan->uuid}");
        $show->assertOk();
        $this->assertTrue($show->json('data.plan.has_pending_stop_request'));
        $this->assertSame('Moving out of the area soon.', $show->json('data.plan.stop_request_note'));

        $this->actingAs($customer)->postJson("/api/v1/recurring-plans/{$plan->uuid}/cancel")->assertOk();
        $this->assertSame(RecurringPlanStatus::Cancelled, $plan->fresh()->status);
        $this->assertNull($plan->fresh()->stop_requested_at);
    }
}
