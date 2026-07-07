<?php

namespace Tests\Feature;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\UserType;
use App\Models\Country;
use App\Models\Job;
use App\Models\Lga;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use App\Models\UserSetting;
use App\Notifications\ReEngagementNotification;
use App\Services\Engagement\ReEngagementService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ReEngagementNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function createPublishedJob(User $customer, JobStatus $status, ?User $artisan = null): Job
    {
        $country = Country::query()->firstOrCreate(
            ['code' => 'NG'],
            [
                'name' => 'Nigeria',
                'phone_code' => '+234',
                'currency_code' => 'NGN',
                'currency_symbol' => 'N',
                'is_active' => true,
                'sort_order' => 0,
            ],
        );
        $state = State::query()->firstOrCreate(
            ['code' => 'LA', 'country_id' => $country->id],
            ['name' => 'Lagos', 'is_active' => true],
        );
        $lga = Lga::query()->firstOrCreate(
            ['name' => 'Ikeja', 'state_id' => $state->id],
            ['is_active' => true],
        );
        $cat = ServiceCategory::query()->create([
            'name' => 'Cleaning '.uniqid(),
            'slug' => 'cleaning-'.uniqid(),
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Deep cleaning',
            'slug' => 'deep-cleaning-'.uniqid(),
            'price' => 5000,
            'avg_hours' => 3,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        return Job::query()->create([
            'title' => 'Test job',
            'customer_id' => $customer->id,
            'artisan_id' => $artisan?->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'street_address' => '12 Demo Street',
            'publication_status' => JobPublicationStatus::Published,
            'status' => $status,
            'completed_at' => $status === JobStatus::Completed ? now() : null,
            'agreed_price' => 5000,
            'offered_price' => 5000,
            'scheduled_date' => now()->toDateString(),
            'scheduled_time' => '09:00',
            'price_type' => 'fixed',
        ]);
    }

    #[Test]
    public function test_interval_increases_every_three_sends(): void
    {
        $service = app(ReEngagementService::class);

        $this->assertSame(2, $service->intervalDaysForSendCount(0));
        $this->assertSame(2, $service->intervalDaysForSendCount(2));
        $this->assertSame(3, $service->intervalDaysForSendCount(3));
        $this->assertSame(4, $service->intervalDaysForSendCount(6));
    }

    #[Test]
    public function test_customer_inactive_two_days_receives_first_message(): void
    {
        Carbon::setTestNow('2026-07-10 12:00:00');

        $user = User::factory()->create([
            'user_type' => UserType::User,
            'last_seen_at' => now()->subDays(2),
            'last_reengagement_notification_at' => null,
            'reengagement_milestone_sent' => null,
        ]);

        Notification::fake();
        $this->artisan('reengagement:dispatch');

        Notification::assertSentTo($user, ReEngagementNotification::class, function (ReEngagementNotification $n): bool {
            return $n->sendCount === 1
                && $n->messageTier === 3
                && str_contains($n->body, 'clean home');
        });
        $this->assertSame(1, $user->fresh()->reengagement_milestone_sent);
    }

    #[Test]
    public function test_customer_with_completed_booking_gets_win_back_copy_on_first_send(): void
    {
        Carbon::setTestNow('2026-07-10 12:00:00');

        $user = User::factory()->create([
            'user_type' => UserType::User,
            'last_seen_at' => now()->subDays(2),
            'last_reengagement_notification_at' => null,
            'reengagement_milestone_sent' => null,
        ]);
        $this->createPublishedJob($user, JobStatus::Completed);

        Notification::fake();
        $this->artisan('reengagement:dispatch');

        Notification::assertSentTo($user, ReEngagementNotification::class, function (ReEngagementNotification $n): bool {
            return $n->messageTier === 14
                && str_contains($n->body, "It's been a while");
        });
        $this->assertSame(1, $user->fresh()->reengagement_milestone_sent);
    }

    #[Test]
    public function test_customer_with_active_pending_job_is_skipped(): void
    {
        Carbon::setTestNow('2026-07-10 12:00:00');

        $user = User::factory()->create([
            'user_type' => UserType::User,
            'last_seen_at' => now()->subDays(5),
            'last_reengagement_notification_at' => null,
        ]);
        $this->createPublishedJob($user, JobStatus::Pending);

        Notification::fake();
        $this->artisan('reengagement:dispatch');

        Notification::assertNothingSent();
    }

    #[Test]
    public function test_second_send_requires_two_day_gap_after_first(): void
    {
        Carbon::setTestNow('2026-07-10 12:00:00');

        $user = User::factory()->create([
            'user_type' => UserType::Artisan,
            'last_seen_at' => now()->subDays(5),
            'last_reengagement_notification_at' => now()->subDay(),
            'reengagement_milestone_sent' => 1,
        ]);

        Notification::fake();
        $this->artisan('reengagement:dispatch');

        Notification::assertNothingSent();
    }

    #[Test]
    public function test_artisan_receives_second_message_after_two_day_gap(): void
    {
        Carbon::setTestNow('2026-07-10 12:00:00');

        $user = User::factory()->create([
            'user_type' => UserType::Artisan,
            'last_seen_at' => now()->subDays(5),
            'last_reengagement_notification_at' => now()->subDays(2),
            'reengagement_milestone_sent' => 1,
        ]);

        Notification::fake();
        $this->artisan('reengagement:dispatch');

        Notification::assertSentTo($user, ReEngagementNotification::class, function (ReEngagementNotification $n): bool {
            return $n->sendCount === 2
                && str_contains($n->body, 'job requests');
        });
    }

    #[Test]
    public function test_send_after_six_prior_requires_four_day_gap(): void
    {
        Carbon::setTestNow('2026-07-10 12:00:00');

        $user = User::factory()->create([
            'user_type' => UserType::User,
            'last_seen_at' => now()->subDays(10),
            'last_reengagement_notification_at' => now()->subDays(3),
            'reengagement_milestone_sent' => 6,
        ]);

        Notification::fake();
        $this->artisan('reengagement:dispatch');

        Notification::assertNothingSent();
    }

    #[Test]
    public function test_send_after_six_prior_succeeds_with_four_day_gap(): void
    {
        Carbon::setTestNow('2026-07-10 12:00:00');

        $user = User::factory()->create([
            'user_type' => UserType::User,
            'last_seen_at' => now()->subDays(10),
            'last_reengagement_notification_at' => now()->subDays(4),
            'reengagement_milestone_sent' => 6,
        ]);

        Notification::fake();
        $this->artisan('reengagement:dispatch');

        Notification::assertSentTo($user, ReEngagementNotification::class, function (ReEngagementNotification $n): bool {
            return $n->sendCount === 7
                && $n->messageTier === 14;
        });
    }

    #[Test]
    public function test_no_send_after_max_send_count(): void
    {
        Carbon::setTestNow('2026-07-10 12:00:00');

        $user = User::factory()->create([
            'user_type' => UserType::User,
            'last_seen_at' => now()->subDays(60),
            'last_reengagement_notification_at' => now()->subDays(10),
            'reengagement_milestone_sent' => 30,
        ]);

        Notification::fake();
        $this->artisan('reengagement:dispatch');

        Notification::assertNothingSent();
    }

    #[Test]
    public function test_record_activity_clears_send_count(): void
    {
        $user = User::factory()->create([
            'reengagement_milestone_sent' => 6,
            'last_seen_at' => now()->subDays(20),
        ]);

        app(ReEngagementService::class)->recordActivity($user);

        $fresh = $user->fresh();
        $this->assertNull($fresh->reengagement_milestone_sent);
        $this->assertTrue($fresh->last_seen_at->greaterThan(now()->subMinute()));
    }

    #[Test]
    public function test_promo_preference_disabled_skips_send(): void
    {
        Carbon::setTestNow('2026-07-10 12:00:00');

        $user = User::factory()->create([
            'user_type' => UserType::User,
            'last_seen_at' => now()->subDays(5),
        ]);
        UserSetting::mergeNotificationSettings((int) $user->id, [
            UserSetting::NOTIFICATION_PROMOS_REFERRALS => false,
        ]);

        Notification::fake();
        $this->artisan('reengagement:dispatch');

        Notification::assertNothingSent();
    }

    #[Test]
    public function test_null_last_seen_at_is_skipped(): void
    {
        $user = User::factory()->create([
            'user_type' => UserType::User,
            'last_seen_at' => null,
        ]);

        Notification::fake();
        $this->artisan('reengagement:dispatch');

        Notification::assertNothingSent();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }
}
