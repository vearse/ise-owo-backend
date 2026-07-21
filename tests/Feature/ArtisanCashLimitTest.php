<?php

namespace Tests\Feature;

use App\Enums\JobEscrowStatus;
use App\Enums\JobPaymentMethod;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\RecurringBillingFrequency;
use App\Enums\RecurringPlanStatus;
use App\Enums\UserType;
use App\Enums\WalletTransactionType;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Models\Job;
use App\Models\JobPayment;
use App\Models\Lga;
use App\Models\RecurringPlan;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use App\Services\Artisan\ArtisanCashFeeSettlementService;
use App\Services\Artisan\ArtisanCashLimitService;
use App\Services\Jobs\ArtisanPoolBuilder;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ArtisanCashLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        config([
            'artisan_cash_limit.mode' => 'enforce',
            'artisan_cash_limit.max_unsettled_cash_jobs' => 3,
            'artisan_cash_limit.settlement_discount_percent' => 5,
            'artisan_cash_limit.settlement_discount_hours' => 72,
            'payments.fees_free_until' => '2000-01-01',
        ]);
        \App\Models\AppSetting::putString(\App\Models\AppSetting::KEY_FEES_FREE_UNTIL, '2000-01-01');
    }

    private function seedCatalog(): array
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
            'name' => 'Plumbing', 'slug' => 'plumbing-cash-limit', 'is_active' => true, 'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Pipe repair',
            'slug' => 'pipe-repair-cash-limit',
            'price' => 10000,
            'avg_hours' => 2,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        return compact('country', 'state', 'lga', 'cat', 'service');
    }

    private function createArtisan(array $x): array
    {
        $artisan = User::factory()->create([
            'user_type' => UserType::Artisan,
            'free_withdrawals_used' => 99,
        ]);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $artisan->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'base_lga_id' => $x['lga']->id,
            'base_state_id' => $x['lga']->state_id,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $x['service']->id,
            'service_category_id' => $x['cat']->id,
            'status' => 'active',
        ]);

        return [$artisan, $profile];
    }

    private function createUnsettledCashJob(User $artisan, array $x, int $platformFeeKobo, ?Carbon $completedAt = null): Job
    {
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $completedAt ??= now();

        $job = Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'artisan_id' => $artisan->id,
            'service_category_id' => $x['cat']->id,
            'service_id' => $x['service']->id,
            'title' => 'Cash job',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '1 Test St',
            'scheduled_date' => $completedAt->toDateString(),
            'scheduled_time' => '09:00:00',
            'scheduled_at' => $completedAt->copy()->setTime(9, 0),
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Completed,
            'completed_at' => $completedAt,
            'agreed_price' => 10000,
        ]);

        JobPayment::query()->create([
            'job_id' => $job->id,
            'payment_method' => JobPaymentMethod::Cash,
            'escrow_status' => JobEscrowStatus::Captured,
            'service_amount_kobo' => 1_000_000,
            'platform_fee_kobo' => $platformFeeKobo,
            'captured_at' => $completedAt,
        ]);

        return $job;
    }

    public function test_discount_not_eligible_before_threshold(): void
    {
        $x = $this->seedCatalog();
        [, $profile] = $this->createArtisan($x);
        $artisan = User::query()->findOrFail($profile->user_id);

        $this->createUnsettledCashJob($artisan, $x, 10_000);
        $this->createUnsettledCashJob($artisan, $x, 10_000);

        $service = app(ArtisanCashLimitService::class);
        $status = $service->status($profile);

        $this->assertSame(2, $status['unsettled_count']);
        $this->assertFalse($status['settlement_discount_eligible']);
        $this->assertNull($status['settlement_discount_expires_at']);
        $this->assertSame(0.0, $status['settlement_discount_percent']);
        $this->assertSame(20_000, $status['settlement_payable_kobo']);
    }

    public function test_discount_eligible_for_72_hours_after_threshold(): void
    {
        $x = $this->seedCatalog();
        [, $profile] = $this->createArtisan($x);
        $artisan = User::query()->findOrFail($profile->user_id);

        $thresholdAt = now()->subHours(24);
        $this->createUnsettledCashJob($artisan, $x, 10_000, $thresholdAt->copy()->subDays(2));
        $this->createUnsettledCashJob($artisan, $x, 10_000, $thresholdAt->copy()->subDay());
        $this->createUnsettledCashJob($artisan, $x, 10_000, $thresholdAt);

        $service = app(ArtisanCashLimitService::class);
        $status = $service->status($profile);

        $this->assertSame(3, $status['unsettled_count']);
        $this->assertTrue($status['settlement_discount_eligible']);
        $this->assertSame(5.0, $status['settlement_discount_percent']);
        $this->assertSame(28_500, $status['settlement_payable_kobo']); // 30k - 5%
        $this->assertNotNull($status['settlement_discount_expires_at']);
        $expiresAt = Carbon::parse($status['settlement_discount_expires_at']);
        $this->assertTrue($expiresAt->equalTo($thresholdAt->copy()->addHours(72)->startOfSecond())
            || abs($expiresAt->diffInSeconds($thresholdAt->copy()->addHours(72))) <= 1);
    }

    public function test_discount_expires_after_72_hours_at_threshold(): void
    {
        $x = $this->seedCatalog();
        [, $profile] = $this->createArtisan($x);
        $artisan = User::query()->findOrFail($profile->user_id);

        $thresholdAt = now()->subHours(73);
        $this->createUnsettledCashJob($artisan, $x, 10_000, $thresholdAt->copy()->subDays(2));
        $this->createUnsettledCashJob($artisan, $x, 10_000, $thresholdAt->copy()->subDay());
        $this->createUnsettledCashJob($artisan, $x, 10_000, $thresholdAt);

        $service = app(ArtisanCashLimitService::class);
        $status = $service->status($profile);

        $this->assertSame(3, $status['unsettled_count']);
        $this->assertFalse($status['settlement_discount_eligible']);
        $this->assertSame(0.0, $status['settlement_discount_percent']);
        $this->assertSame(30_000, $status['settlement_payable_kobo']);
    }

    public function test_settlement_applies_discount_within_window(): void
    {
        $x = $this->seedCatalog();
        [$artisan, $profile] = $this->createArtisan($x);

        $thresholdAt = now()->subHours(12);
        $this->createUnsettledCashJob($artisan, $x, 10_000, $thresholdAt->copy()->subDays(2));
        $this->createUnsettledCashJob($artisan, $x, 10_000, $thresholdAt->copy()->subDay());
        $this->createUnsettledCashJob($artisan, $x, 10_000, $thresholdAt);

        $wallet = app(WalletProvisioner::class)->forUser($artisan);
        app(WalletLedgerService::class)->creditAvailable(
            wallet: $wallet,
            amountKobo: 50_000,
            type: WalletTransactionType::TopUp,
            idempotencyKey: 'test:topup:cash-limit',
        );

        Sanctum::actingAs($artisan);

        $this->postJson('/api/v1/artisan/cash-limit/settle', [
            'idempotency_key' => 'settle:discounted',
        ])->assertOk()
            ->assertJsonPath('data.settlement.payable_kobo', 28_500)
            ->assertJsonPath('data.settlement.discount_percent', 5)
            ->assertJsonPath('data.cash_limit.unsettled_count', 0);
    }

    public function test_settlement_charges_full_price_after_discount_window(): void
    {
        $x = $this->seedCatalog();
        [$artisan, $profile] = $this->createArtisan($x);

        $thresholdAt = now()->subHours(80);
        $this->createUnsettledCashJob($artisan, $x, 10_000, $thresholdAt->copy()->subDays(2));
        $this->createUnsettledCashJob($artisan, $x, 10_000, $thresholdAt->copy()->subDay());
        $this->createUnsettledCashJob($artisan, $x, 10_000, $thresholdAt);

        $wallet = app(WalletProvisioner::class)->forUser($artisan);
        app(WalletLedgerService::class)->creditAvailable(
            wallet: $wallet,
            amountKobo: 50_000,
            type: WalletTransactionType::TopUp,
            idempotencyKey: 'test:topup:cash-limit-full',
        );

        Sanctum::actingAs($artisan);

        $this->postJson('/api/v1/artisan/cash-limit/settle', [
            'idempotency_key' => 'settle:full-price',
        ])->assertOk()
            ->assertJsonPath('data.settlement.payable_kobo', 30_000)
            ->assertJsonPath('data.settlement.discount_percent', 0);
    }

    public function test_accept_blocked_at_threshold(): void
    {
        $x = $this->seedCatalog();
        [$artisan, $profile] = $this->createArtisan($x);

        for ($i = 0; $i < 3; $i++) {
            $this->createUnsettledCashJob($artisan, $x, 10_000, now()->subDays(3 - $i));
        }

        Sanctum::actingAs($artisan);

        $this->getJson('/api/v1/artisan/cash-limit')
            ->assertOk()
            ->assertJsonPath('data.is_blocked', true)
            ->assertJsonPath('data.settlement_discount_eligible', true);
    }

    public function test_zero_fee_cash_job_not_counted(): void
    {
        $x = $this->seedCatalog();
        [, $profile] = $this->createArtisan($x);
        $artisan = User::query()->findOrFail($profile->user_id);

        $this->createUnsettledCashJob($artisan, $x, 0);
        $this->createUnsettledCashJob($artisan, $x, 10_000);

        $service = app(ArtisanCashLimitService::class);
        $this->assertSame(1, $service->unsettledCount($profile));
    }

    public function test_wallet_payment_not_counted(): void
    {
        $x = $this->seedCatalog();
        [, $profile] = $this->createArtisan($x);
        $artisan = User::query()->findOrFail($profile->user_id);
        $customer = User::factory()->create(['user_type' => UserType::User]);

        $job = Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'artisan_id' => $artisan->id,
            'service_category_id' => $x['cat']->id,
            'service_id' => $x['service']->id,
            'title' => 'Wallet job',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '1 Test St',
            'scheduled_date' => now()->toDateString(),
            'scheduled_time' => '09:00:00',
            'scheduled_at' => now(),
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Completed,
            'completed_at' => now(),
            'agreed_price' => 10000,
        ]);

        JobPayment::query()->create([
            'job_id' => $job->id,
            'payment_method' => JobPaymentMethod::Wallet,
            'escrow_status' => JobEscrowStatus::Released,
            'service_amount_kobo' => 1_000_000,
            'platform_fee_kobo' => 20_000,
            'captured_at' => now(),
        ]);

        $service = app(ArtisanCashLimitService::class);
        $this->assertSame(0, $service->unsettledCount($profile));
    }

    public function test_settlement_rejected_when_wallet_insufficient(): void
    {
        $x = $this->seedCatalog();
        [$artisan] = $this->createArtisan($x);

        for ($i = 0; $i < 3; $i++) {
            $this->createUnsettledCashJob($artisan, $x, 10_000, now()->subDays(3 - $i));
        }

        Sanctum::actingAs($artisan);

        $this->postJson('/api/v1/artisan/cash-limit/settle', [
            'idempotency_key' => 'settle:insufficient',
        ])->assertStatus(422)
            ->assertJsonPath('errors.wallet.0', fn ($msg) => str_contains((string) $msg, 'Insufficient'));
    }

    public function test_auth_me_includes_cash_limit_summary(): void
    {
        $x = $this->seedCatalog();
        [$artisan] = $this->createArtisan($x);
        $this->createUnsettledCashJob($artisan, $x, 10_000);

        Sanctum::actingAs($artisan);

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.cash_limit.show_countdown', true)
            ->assertJsonPath('data.cash_limit.unsettled_count', 1);
    }

    public function test_pool_builder_excludes_blocked_artisan(): void
    {
        $x = $this->seedCatalog();
        [$artisan, $profile] = $this->createArtisan($x);
        $customer = User::factory()->create(['user_type' => UserType::User]);

        for ($i = 0; $i < 3; $i++) {
            $this->createUnsettledCashJob($artisan, $x, 10_000, now()->subDays(3 - $i));
        }

        $job = Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'service_category_id' => $x['cat']->id,
            'service_id' => $x['service']->id,
            'title' => 'Dispatch job',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '1 Test St',
            'scheduled_date' => now()->addDay()->toDateString(),
            'scheduled_time' => '09:00:00',
            'scheduled_at' => now()->addDay()->setTime(9, 0),
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Dispatching,
        ]);

        $pool = app(ArtisanPoolBuilder::class)->eligibleProfiles($job);

        $this->assertTrue(app(ArtisanCashLimitService::class)->isAcceptanceBlocked($profile));
        $this->assertFalse(
            $pool->contains(fn (ArtisanProfile $p) => (int) $p->user_id === (int) $artisan->id)
        );
    }

    public function test_assert_can_accept_throws_cash_limit_blocked(): void
    {
        $x = $this->seedCatalog();
        [, $profile] = $this->createArtisan($x);
        $artisan = User::query()->findOrFail($profile->user_id);

        for ($i = 0; $i < 3; $i++) {
            $this->createUnsettledCashJob($artisan, $x, 10_000);
        }

        $this->expectException(\App\Exceptions\CashLimitBlockedException::class);
        app(ArtisanCashLimitService::class)->assertCanAccept($profile);
    }

    public function test_unsettled_cash_jobs_ignored_while_fees_promo_active(): void
    {
        config(['payments.fees_free_until' => '2099-12-31']);
        \App\Models\AppSetting::putString(\App\Models\AppSetting::KEY_FEES_FREE_UNTIL, '2099-12-31');
        Carbon::setTestNow('2026-07-01');

        $x = $this->seedCatalog();
        [$artisan, $profile] = $this->createArtisan($x);

        for ($i = 0; $i < 3; $i++) {
            $this->createUnsettledCashJob($artisan, $x, 10_000, now()->subDays(3 - $i));
        }

        $service = app(ArtisanCashLimitService::class);
        $this->assertSame(0, $service->unsettledCount($profile));
        $this->assertSame(0, $service->serviceFeeOwedKobo($profile));
        $this->assertFalse($service->isAcceptanceBlocked($profile));
    }

    public function test_recurring_cash_jobs_count_during_fees_promo(): void
    {
        config(['payments.fees_free_until' => '2099-12-31']);
        Carbon::setTestNow('2026-07-01');

        $x = $this->seedCatalog();
        [$artisan, $profile] = $this->createArtisan($x);
        $customer = User::factory()->create(['user_type' => UserType::User]);

        $sourceJob = Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'service_category_id' => $x['cat']->id,
            'service_id' => $x['service']->id,
            'title' => 'Recurring source',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '1 Street',
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Completed,
            'agreed_price' => 10000,
        ]);

        $plan = RecurringPlan::query()->create([
            'customer_id' => $customer->id,
            'original_job_id' => $sourceJob->id,
            'service_id' => $x['service']->id,
            'service_category_id' => $x['cat']->id,
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '1 Street',
            'agreed_price' => 10000,
            'billing_amount' => 10000,
            'billing_frequency' => RecurringBillingFrequency::Weekly,
            'frequency' => \App\Enums\RecurringFrequency::Weekly,
            'days_of_week' => [3],
            'preferred_time' => '09:00:00',
            'remind_before_days' => 1,
            'allow_artisan_replacement' => true,
            'status' => RecurringPlanStatus::Active,
            'anchor_date' => now()->toDateString(),
            'next_occurrence_date' => now()->toDateString(),
        ]);

        for ($i = 0; $i < 3; $i++) {
            $job = $this->createUnsettledCashJob($artisan, $x, 10_000, now()->subDays(3 - $i));
            $job->update(['recurring_plan_id' => $plan->id]);
        }

        $service = app(ArtisanCashLimitService::class);
        $this->assertSame(3, $service->unsettledCount($profile));
        $this->assertTrue($service->isAcceptanceBlocked($profile));
    }

    public function test_cash_capture_blocked_at_threshold(): void
    {
        $x = $this->seedCatalog();
        [$artisan] = $this->createArtisan($x);
        $customer = User::factory()->create([
            'user_type' => UserType::User,
            'free_booking_fees_used' => 2,
            'pin_hash' => bcrypt('123456'),
        ]);

        for ($i = 0; $i < 3; $i++) {
            $this->createUnsettledCashJob($artisan, $x, 10_000, now()->subDays(3 - $i));
        }

        $job = Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'artisan_id' => $artisan->id,
            'service_category_id' => $x['cat']->id,
            'service_id' => $x['service']->id,
            'title' => 'Blocked capture',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '1 Test St',
            'scheduled_date' => now()->toDateString(),
            'scheduled_time' => '09:00:00',
            'scheduled_at' => now(),
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::InProgress,
            'agreed_price' => 10000,
        ]);

        JobPayment::query()->create([
            'job_id' => $job->id,
            'escrow_status' => JobEscrowStatus::DepositHeld,
            'booking_fee_kobo' => 30_000,
            'deposit_held_kobo' => 30_000,
        ]);

        Sanctum::actingAs($customer);

        $this->postJson("/api/v1/jobs/{$job->uuid}/payment/capture", [
            'final_price_ngn' => 10000,
            'payment_method' => 'cash',
            'idempotency_key' => 'capture:cash:blocked',
        ])->assertStatus(422)
            ->assertJsonPath('code', 'cash_limit_blocked');
    }
}
