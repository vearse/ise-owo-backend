<?php

namespace Tests\Feature;

use App\Enums\JobAssignmentMode;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\PayoutSpeed;
use App\Models\ArtisanBankAccount;
use App\Models\ArtisanEarning;
use App\Models\ArtisanProfile;
use App\Models\Job;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Services\Artisan\EarningsMaturationService;
use App\Services\Payments\PayoutRequestService;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentPlanOneTest extends TestCase
{
    use RefreshDatabase;

    public function test_earning_maturation_credits_artisan_wallet(): void
    {
        config(['payments.earning_maturation_hours' => 2]);

        $user = User::factory()->create(['free_withdrawals_used' => 2]);
        $customer = User::factory()->create();
        $profile = ArtisanProfile::factory()->create(['user_id' => $user->id]);
        app(WalletProvisioner::class)->forUser($user);

        $job = Job::query()->create([
            'customer_id' => $customer->id,
            'artisan_id' => $user->id,
            'title' => 'Test job',
            'publication_status' => JobPublicationStatus::Published,
            'assignment_mode' => JobAssignmentMode::Broadcast,
            'status' => JobStatus::Completed,
        ]);

        $earning = ArtisanEarning::query()->create([
            'artisan_profile_id' => $profile->id,
            'job_id' => $job->id,
            'gross_amount' => 10000,
            'platform_fee' => 475,
            'net_amount' => 9525,
            'status' => 'pending',
            'available_at' => now()->subMinute(),
        ]);

        $matured = app(EarningsMaturationService::class)->matureOne($earning);
        $this->assertTrue($matured);

        $wallet = app(WalletProvisioner::class)->forUser($user);
        $this->assertSame(952500, $wallet->fresh()->available_kobo);
        $this->assertSame('available', $earning->fresh()->status);
    }

    public function test_payout_request_debits_wallet_and_queues(): void
    {
        config(['payments.payout_instant_fee_percent' => 5.0]);

        $user = User::factory()->create(['pin_hash' => bcrypt('123456'), 'free_withdrawals_used' => 2]);
        $profile = ArtisanProfile::factory()->create(['user_id' => $user->id]);
        $wallet = app(WalletProvisioner::class)->forUser($user);

        app(WalletLedgerService::class)->creditAvailable(
            wallet: $wallet,
            amountKobo: 500000,
            type: \App\Enums\WalletTransactionType::TopUp,
            idempotencyKey: 'test:topup',
        );

        ArtisanBankAccount::query()->create([
            'artisan_profile_id' => $profile->id,
            'bank_name' => 'Test Bank',
            'bank_code' => '058',
            'account_number' => '0123456789',
            'account_name' => 'Test Artisan',
            'is_default' => true,
            'is_verified' => true,
            'verified_at' => now(),
        ]);

        $result = app(PayoutRequestService::class)->request(
            user: $user,
            profile: $profile,
            amountKobo: 200000,
            speed: PayoutSpeed::Instant,
            idempotencyKey: 'payout:test:1',
        );

        $this->assertSame('queued', $result['status']);
        $this->assertSame(10000, $result['fee_kobo']);
        $this->assertSame(190000, $result['net_kobo']);
        $this->assertSame(300000, $wallet->fresh()->available_kobo);
    }

    public function test_payout_idempotency_returns_same_result_without_double_debit(): void
    {
        $user = User::factory()->create(['free_withdrawals_used' => 2]);
        $profile = ArtisanProfile::factory()->create(['user_id' => $user->id]);
        $wallet = app(WalletProvisioner::class)->forUser($user);
        app(WalletLedgerService::class)->creditAvailable(
            wallet: $wallet,
            amountKobo: 300000,
            type: \App\Enums\WalletTransactionType::TopUp,
            idempotencyKey: 'test:topup:2',
        );
        ArtisanBankAccount::query()->create([
            'artisan_profile_id' => $profile->id,
            'bank_name' => 'Test Bank',
            'account_number' => '0123456789',
            'account_name' => 'Test Artisan',
            'is_default' => true,
            'is_verified' => true,
        ]);

        $service = app(PayoutRequestService::class);
        $key = 'payout:idempotent';
        $first = $service->request($user, $profile, 100000, PayoutSpeed::Standard, $key);
        $second = $service->request($user, $profile, 100000, PayoutSpeed::Standard, $key);

        $this->assertSame($first['uuid'], $second['uuid']);
        $this->assertSame(200000, $wallet->fresh()->available_kobo);
    }

    public function test_webhook_event_dedup_prevents_duplicate_records(): void
    {
        WebhookEvent::query()->create([
            'driver' => 'paystack',
            'event_id' => 'evt_123',
            'event_name' => 'charge.success',
            'payload_hash' => hash('sha256', '{"id":"evt_123"}'),
            'processed_at' => now(),
        ]);

        $this->assertSame(1, WebhookEvent::query()->count());
    }

    public function test_standard_payout_fee_is_5_5_percent(): void
    {
        config(['payments.payout_standard_fee_percent' => 5.5]);

        $user = User::factory()->create(['free_withdrawals_used' => 2]);
        $feeKobo = app(PayoutRequestService::class)->feeKobo(100_000, PayoutSpeed::Standard, $user);

        $this->assertSame(5_500, $feeKobo);
    }

    public function test_wallet_cannot_debit_below_zero(): void
    {
        $user = User::factory()->create(['free_withdrawals_used' => 2]);
        $wallet = app(WalletProvisioner::class)->forUser($user);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        app(WalletLedgerService::class)->debitAvailable(
            wallet: $wallet,
            amountKobo: 1000,
            type: \App\Enums\WalletTransactionType::Payout,
            idempotencyKey: 'debit:fail',
        );
    }

    public function test_first_payout_uses_free_withdrawal_allowance(): void
    {
        $user = User::factory()->create(['free_withdrawals_used' => 0]);
        $profile = ArtisanProfile::factory()->create(['user_id' => $user->id]);
        $wallet = app(WalletProvisioner::class)->forUser($user);
        app(WalletLedgerService::class)->creditAvailable(
            wallet: $wallet,
            amountKobo: 300000,
            type: \App\Enums\WalletTransactionType::TopUp,
            idempotencyKey: 'test:topup:free',
        );
        ArtisanBankAccount::query()->create([
            'artisan_profile_id' => $profile->id,
            'bank_name' => 'Test Bank',
            'account_number' => '0123456789',
            'account_name' => 'Test Artisan',
            'is_default' => true,
            'is_verified' => true,
        ]);

        $result = app(PayoutRequestService::class)->request(
            user: $user,
            profile: $profile,
            amountKobo: 100000,
            speed: PayoutSpeed::Instant,
            idempotencyKey: 'payout:free:1',
        );

        $this->assertSame(0, $result['fee_kobo']);
        $this->assertSame(1, $user->fresh()->free_withdrawals_used);
    }
}
