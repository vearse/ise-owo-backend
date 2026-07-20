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
use App\Models\AppSetting;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Models\Job;
use App\Models\JobPayment;
use App\Models\Lga;
use App\Models\RecurringPlan;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServicePackage;
use App\Models\State;
use App\Models\User;
use App\Models\UserLocation;
use App\Services\Payments\EscrowService;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingFeeAtPublishTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        AppSetting::putString(AppSetting::KEY_FEES_FREE_UNTIL, '2000-01-01');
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
            'name' => 'Plumbing', 'slug' => 'plumbing-publish-fee', 'is_active' => true, 'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Toilet repair',
            'slug' => 'toilet-repair-publish-fee',
            'price' => 10000,
            'avg_hours' => 2,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $package = ServicePackage::query()->create([
            'service_id' => $service->id,
            'name' => 'Standard',
            'price' => 10000,
            'estimated_hours' => 2,
            'sort_order' => 0,
            'is_active' => true,
        ]);

        return compact('country', 'state', 'lga', 'cat', 'service', 'package');
    }

    private function createArtisan($lga, $cat, $service): User
    {
        $artisan = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $artisan->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'base_lga_id' => $lga->id,
            'base_state_id' => $lga->state_id,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'status' => 'active',
        ]);

        return $artisan;
    }

    private function fundCustomer(User $customer, int $kobo): void
    {
        $wallet = app(WalletProvisioner::class)->forUser($customer);
        app(WalletLedgerService::class)->creditAvailable(
            wallet: $wallet,
            amountKobo: $kobo,
            type: WalletTransactionType::TopUp,
            idempotencyKey: 'test:topup:'.$customer->id.':'.uniqid('', true),
        );
    }

    private function draftJobPayload(array $x, User $customer): string
    {
        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '1 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = $create->json('data.uuid');
        $futureDate = now()->addDays(5)->format('Y-m-d');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => 'Leaking toilet needs repair.',
            'service_package_id' => $x['package']->id,
            'scheduled_date' => $futureDate,
            'scheduled_time' => '09:30',
            'offered_price' => 10000,
            'duration_hours' => 2,
        ])->assertOk();

        return $uuid;
    }

    public function test_publish_blocked_when_wallet_below_booking_fee(): void
    {
        $x = $this->seedCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $this->createArtisan($x['lga'], $x['cat'], $x['service']);
        $customer->update(['free_booking_fees_used' => 99]);

        $uuid = $this->draftJobPayload($x, $customer);

        $this->postJson("/api/v1/jobs/{$uuid}/publish")
            ->assertStatus(422)
            ->assertJsonPath('errors.wallet.0', fn ($msg) => str_contains((string) $msg, 'Insufficient wallet balance'));
    }

    public function test_publish_holds_booking_fee_and_is_idempotent(): void
    {
        $x = $this->seedCatalog();
        $customer = User::factory()->create([
            'user_type' => UserType::User,
            'free_booking_fees_used' => 2,
        ]);
        $this->createArtisan($x['lga'], $x['cat'], $x['service']);
        $this->fundCustomer($customer, 50_000);

        $uuid = $this->draftJobPayload($x, $customer);

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        $wallet = app(WalletProvisioner::class)->forUser($customer)->fresh();
        $this->assertSame(30_000, $wallet->escrow_kobo);
        $this->assertSame(20_000, $wallet->available_kobo);

        $payment = JobPayment::query()->whereHas('job', fn ($q) => $q->where('uuid', $uuid))->first();
        $this->assertNotNull($payment);
        $this->assertSame(JobEscrowStatus::DepositHeld, $payment->escrow_status);
        $this->assertSame(30_000, $payment->deposit_held_kobo);
        $this->assertSame(30_000, $payment->booking_fee_kobo);

        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $second = app(EscrowService::class)->holdBookingFeeAtPublish($job, $customer, 'publish:booking_fee:'.$uuid);
        $this->assertSame($payment->id, $second->id);
        $this->assertSame(30_000, app(WalletProvisioner::class)->forUser($customer)->fresh()->escrow_kobo);
    }

    public function test_free_booking_fee_skips_wallet_debit_at_publish(): void
    {
        $x = $this->seedCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User, 'free_booking_fees_used' => 0]);
        $this->createArtisan($x['lga'], $x['cat'], $x['service']);

        $uuid = $this->draftJobPayload($x, $customer);

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        $wallet = app(WalletProvisioner::class)->forUser($customer)->fresh();
        $this->assertSame(0, $wallet->escrow_kobo);
        $this->assertSame(1, $customer->fresh()->free_booking_fees_used);

        $payment = JobPayment::query()->whereHas('job', fn ($q) => $q->where('uuid', $uuid))->first();
        $this->assertTrue($payment->booking_fee_waived);
    }

    private function customerWithPin(User $customer): User
    {
        $customer->update(['pin_hash' => bcrypt('123456')]);

        return $customer->fresh();
    }

    public function test_handshake_charges_booking_fee_delta_when_price_increases(): void
    {
        $x = $this->seedCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User, 'free_booking_fees_used' => 2]);
        $customer = $this->customerWithPin($customer);
        $this->createArtisan($x['lga'], $x['cat'], $x['service']);
        $this->fundCustomer($customer, 100_000);

        $uuid = $this->draftJobPayload($x, $customer);
        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/escrow/hold", [
            'agreed_price_ngn' => 20000,
            'idempotency_key' => 'hold:test:delta',
        ])->assertOk();

        $payment = JobPayment::query()->whereHas('job', fn ($q) => $q->where('uuid', $uuid))->firstOrFail();
        $this->assertSame(60_000, $payment->booking_fee_kobo);
        $this->assertSame(60_000, $payment->deposit_held_kobo);
    }

    public function test_capture_with_cash_does_not_hold_deposit(): void
    {
        $x = $this->seedCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User, 'free_booking_fees_used' => 2]);
        $customer = $this->customerWithPin($customer);
        $artisan = $this->createArtisan($x['lga'], $x['cat'], $x['service']);
        $this->fundCustomer($customer, 200_000);

        $uuid = $this->draftJobPayload($x, $customer);
        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $job->update([
            'status' => JobStatus::InProgress,
            'artisan_id' => $artisan->id,
            'agreed_price' => 10000,
        ]);

        $this->postJson("/api/v1/jobs/{$uuid}/payment/capture", [
            'final_price_ngn' => 10000,
            'payment_method' => 'cash',
            'idempotency_key' => 'capture:cash:test',
        ])->assertOk();

        $payment = JobPayment::query()->where('job_id', $job->id)->firstOrFail();
        $this->assertSame(JobPaymentMethod::Cash, $payment->payment_method);
        $this->assertSame(0, $payment->deposit_kobo);
        $this->assertSame(30_000, $payment->booking_fee_kobo);
    }

    public function test_publish_holds_booking_fee_only_even_when_wallet_allows_full_service(): void
    {
        $x = $this->seedCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User, 'free_booking_fees_used' => 2]);
        $this->createArtisan($x['lga'], $x['cat'], $x['service']);
        $this->fundCustomer($customer, 1_100_000);

        $uuid = $this->draftJobPayload($x, $customer);
        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        $payment = JobPayment::query()->whereHas('job', fn ($q) => $q->where('uuid', $uuid))->firstOrFail();
        $this->assertSame(30_000, $payment->deposit_held_kobo);
        $this->assertSame(30_000, $payment->booking_fee_kobo);
    }

    public function test_final_price_cannot_go_below_agreed(): void
    {
        $x = $this->seedCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User, 'free_booking_fees_used' => 2]);
        $customer = $this->customerWithPin($customer);
        $artisan = $this->createArtisan($x['lga'], $x['cat'], $x['service']);
        $this->fundCustomer($customer, 500_000);

        $uuid = $this->draftJobPayload($x, $customer);
        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $job->update([
            'status' => JobStatus::InProgress,
            'artisan_id' => $artisan->id,
            'agreed_price' => 10000,
        ]);

        $this->postJson("/api/v1/jobs/{$uuid}/payment/capture", [
            'final_price_ngn' => 9000,
            'payment_method' => 'cash',
            'idempotency_key' => 'capture:below:agreed',
        ])->assertStatus(422)
            ->assertJsonPath('errors.final_price_ngn.0', fn ($msg) => str_contains((string) $msg, 'below the agreed price'));
    }

    public function test_capture_keeps_handshake_booking_fee_when_final_price_higher(): void
    {
        $x = $this->seedCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User, 'free_booking_fees_used' => 2]);
        $customer = $this->customerWithPin($customer);
        $artisan = $this->createArtisan($x['lga'], $x['cat'], $x['service']);
        $this->fundCustomer($customer, 800_000);

        $uuid = $this->draftJobPayload($x, $customer);
        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/escrow/hold", [
            'agreed_price_ngn' => 10000,
            'idempotency_key' => 'hold:agreed:10k',
        ])->assertOk();

        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $job->update([
            'status' => JobStatus::InProgress,
            'artisan_id' => $artisan->id,
            'agreed_price' => 10000,
        ]);

        $this->postJson("/api/v1/jobs/{$uuid}/payment/capture", [
            'final_price_ngn' => 15000,
            'payment_method' => 'cash',
            'idempotency_key' => 'capture:higher:cash',
        ])->assertOk();

        $payment = JobPayment::query()->where('job_id', $job->id)->firstOrFail();
        $this->assertSame(30_000, $payment->booking_fee_kobo);
        $this->assertNotSame(45_000, $payment->booking_fee_kobo);
    }

    public function test_capture_with_wallet_holds_full_service_amount(): void
    {
        $x = $this->seedCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User, 'free_booking_fees_used' => 2]);
        $customer = $this->customerWithPin($customer);
        $artisan = $this->createArtisan($x['lga'], $x['cat'], $x['service']);
        $this->fundCustomer($customer, 1_500_000);

        $uuid = $this->draftJobPayload($x, $customer);
        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $job->update([
            'status' => JobStatus::InProgress,
            'artisan_id' => $artisan->id,
            'agreed_price' => 10000,
        ]);

        $this->postJson("/api/v1/jobs/{$uuid}/payment/capture", [
            'final_price_ngn' => 10000,
            'payment_method' => 'wallet',
            'idempotency_key' => 'capture:wallet:test',
        ])->assertOk();

        $payment = JobPayment::query()->where('job_id', $job->id)->firstOrFail();
        $this->assertSame(JobPaymentMethod::Wallet, $payment->payment_method);
        $this->assertSame(0, $payment->deposit_kobo);
        $this->assertSame(1_000_000, $payment->service_amount_kobo);
        $this->assertSame(1_030_000, $payment->deposit_held_kobo);

        $earning = \App\Models\ArtisanEarning::query()->where('job_id', $job->id)->first();
        $this->assertNotNull($earning);
        $this->assertSame('pending', $earning->status);
        $this->assertSame(10000.0, (float) $earning->gross_amount);
    }

    public function test_recurring_visit_charges_booking_fee_during_fees_promo(): void
    {
        AppSetting::putString(AppSetting::KEY_FEES_FREE_UNTIL, '2099-12-31');
        AppSetting::putInt(AppSetting::KEY_CUSTOMER_BOOKING_KYC_JOB_THRESHOLD, 99);

        $x = $this->seedCatalog();
        $customer = User::factory()->create([
            'user_type' => UserType::User,
            'free_booking_fees_used' => 0,
        ]);
        $this->createArtisan($x['lga'], $x['cat'], $x['service']);
        $this->fundCustomer($customer, 100_000);

        $sourceJob = Job::query()->create([
            'customer_id' => $customer->id,
            'service_id' => $x['service']->id,
            'service_category_id' => $x['cat']->id,
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '1 Street',
            'title' => 'Recurring source',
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

        $uuid = $this->draftJobPayload($x, $customer);
        Job::query()->where('uuid', $uuid)->update(['recurring_plan_id' => $plan->id]);

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        $payment = JobPayment::query()->whereHas('job', fn ($q) => $q->where('uuid', $uuid))->firstOrFail();
        $this->assertFalse($payment->booking_fee_waived);
        $this->assertSame(25_000, $payment->booking_fee_kobo);
        $this->assertSame(0, $customer->fresh()->free_booking_fees_used);
    }

    public function test_publish_uses_payment_protection_when_available_balance_short(): void
    {
        $x = $this->seedCatalog();
        $customer = User::factory()->create([
            'user_type' => UserType::User,
            'free_booking_fees_used' => 2,
        ]);
        $this->createArtisan($x['lga'], $x['cat'], $x['service']);
        $this->fundCustomer($customer, 30_000);

        $wallet = app(WalletProvisioner::class)->forUser($customer);
        app(WalletLedgerService::class)->moveToEscrow(
            wallet: $wallet,
            amountKobo: 20_000,
            type: WalletTransactionType::EscrowHold,
            reference: null,
            idempotencyKey: 'test:escrow:protection:'.uniqid('', true),
        );

        $uuid = $this->draftJobPayload($x, $customer);

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        $wallet = $wallet->fresh();
        $this->assertSame(30_000, $wallet->escrow_kobo);
        $this->assertSame(0, $wallet->available_kobo);
    }
}
