<?php

namespace Tests\Feature;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\RecurringBillingPeriodStatus;
use App\Enums\RecurringOccurrenceStatus;
use App\Enums\RecurringPlanStatus;
use App\Enums\UserType;
use App\Jobs\SendRecurringOccurrenceNudgeJob;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Models\Job;
use App\Models\Lga;
use App\Models\RecurringBillingPeriod;
use App\Models\RecurringOccurrence;
use App\Models\RecurringPlan;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use App\Models\UserKyc;
use App\Models\UserLocation;
use App\Services\Recurring\RecurringScheduleProcessor;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProcessRecurringSchedulesCommandTest extends TestCase
{
    use RefreshDatabase;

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
            'name' => 'Cleaning', 'slug' => 'cleaning-scheduler-test', 'is_active' => true, 'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Deep cleaning',
            'slug' => 'deep-cleaning-scheduler-test',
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

    private function createActivePlan(User $customer, Job $job, array $overrides = []): RecurringPlan
    {
        return RecurringPlan::query()->create(array_merge([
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
            'auto_confirm' => false,
            'allow_artisan_replacement' => true,
            'status' => RecurringPlanStatus::Active,
            'anchor_date' => '2026-06-02',
            'next_occurrence_date' => '2026-06-09',
        ], $overrides));
    }

    private function seedArtisanForJob(Job $job): void
    {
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
    }

    #[Test]
    public function processor_does_not_duplicate_occurrences(): void
    {
        Carbon::setTestNow('2026-06-02');
        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob();
        $this->createActivePlan($customer, $job);

        $processor = app(RecurringScheduleProcessor::class);
        $processor->run(Carbon::parse('2026-06-02'));
        $firstCount = RecurringOccurrence::query()->count();

        $processor->run(Carbon::parse('2026-06-02'));
        $this->assertSame($firstCount, RecurringOccurrence::query()->count());
        $this->assertGreaterThan(0, $firstCount);

        Carbon::setTestNow();
    }

    #[Test]
    public function processor_dispatches_nudge_on_remind_date(): void
    {
        Carbon::setTestNow('2026-06-07');
        Queue::fake();

        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob();
        $plan = $this->createActivePlan($customer, $job, ['remind_before_days' => 2]);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'scheduled_for' => '2026-06-09',
            'status' => RecurringOccurrenceStatus::PendingConfirmation,
        ]);

        app(RecurringScheduleProcessor::class)->run(Carbon::parse('2026-06-07'));

        Queue::assertPushed(SendRecurringOccurrenceNudgeJob::class, fn ($job) => $job->occurrenceId === $occurrence->id);
        $this->assertNotNull($occurrence->fresh()->notification_sent_at);

        Carbon::setTestNow();
    }

    #[Test]
    public function processor_auto_books_day_before_even_when_auto_confirm_disabled(): void
    {
        Carbon::setTestNow('2026-06-08');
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

        $plan = $this->createActivePlan($customer, $job, [
            'auto_confirm' => false,
            'preferred_artisan_id' => $artisan->id,
        ]);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'scheduled_for' => '2026-06-09',
            'status' => RecurringOccurrenceStatus::PendingConfirmation,
            'notification_sent_at' => now(),
        ]);

        app(RecurringScheduleProcessor::class)->run(Carbon::parse('2026-06-08'));

        $occurrence->refresh();
        $this->assertSame(RecurringOccurrenceStatus::Confirmed, $occurrence->status);
        $this->assertNotNull($occurrence->job_id);

        Carbon::setTestNow();
    }

    #[Test]
    public function processor_auto_confirms_per_occurrence_when_enabled(): void
    {
        Carbon::setTestNow('2026-06-08');
        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob();
        $this->seedArtisanForJob($job);
        $artisanId = ArtisanProfile::query()->where('base_lga_id', $job->lga_id)->value('user_id');

        $plan = $this->createActivePlan($customer, $job, [
            'auto_confirm' => true,
            'billing_frequency' => 'per_occurrence',
            'preferred_artisan_id' => $artisanId,
        ]);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'scheduled_for' => '2026-06-09',
            'status' => RecurringOccurrenceStatus::PendingConfirmation,
            'notification_sent_at' => now(),
        ]);

        app(RecurringScheduleProcessor::class)->run(Carbon::parse('2026-06-08'));

        $occurrence->refresh();
        $this->assertSame(RecurringOccurrenceStatus::Confirmed, $occurrence->status);
        $this->assertNotNull($occurrence->job_id);
        $this->assertTrue($occurrence->auto_confirmed);

        Carbon::setTestNow();
    }

    #[Test]
    public function processor_skips_prepaid_when_billing_period_unpaid(): void
    {
        Carbon::setTestNow('2026-06-08');
        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob();
        $this->seedArtisanForJob($job);
        $artisanId = ArtisanProfile::query()->where('base_lga_id', $job->lga_id)->value('user_id');

        $plan = $this->createActivePlan($customer, $job, [
            'auto_confirm' => true,
            'billing_frequency' => 'weekly',
            'preferred_artisan_id' => $artisanId,
        ]);

        $period = RecurringBillingPeriod::query()->create([
            'recurring_plan_id' => $plan->id,
            'period_start' => '2026-06-02',
            'period_end' => '2026-06-08',
            'total_amount' => 10000,
            'booking_fee' => 200,
            'payment_status' => RecurringBillingPeriodStatus::Pending,
        ]);

        $occurrence = RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'billing_period_id' => $period->id,
            'scheduled_for' => '2026-06-09',
            'status' => RecurringOccurrenceStatus::PendingConfirmation,
            'notification_sent_at' => now(),
        ]);

        app(RecurringScheduleProcessor::class)->run(Carbon::parse('2026-06-08'));

        $occurrence->refresh();
        $this->assertSame(RecurringOccurrenceStatus::PendingConfirmation, $occurrence->status);
        $this->assertNull($occurrence->job_id);

        Carbon::setTestNow();
    }

    #[Test]
    public function artisan_command_runs_processor(): void
    {
        Carbon::setTestNow('2026-06-02');
        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob();
        $this->createActivePlan($customer, $job);

        $this->artisan('recurring:process-daily')->assertSuccessful();
        $this->assertGreaterThan(0, RecurringOccurrence::query()->count());

        Carbon::setTestNow();
    }
}
