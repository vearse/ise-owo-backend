<?php

namespace Tests\Feature;

use App\Enums\CancellationParty;
use App\Enums\JobAssignmentMode;
use App\Enums\JobEscrowStatus;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\StrikeStatus;
use App\Enums\WalletTransactionType;
use App\Models\ArtisanProfile;
use App\Models\Job;
use App\Models\JobPayment;
use App\Models\ArtisanStrike;
use App\Models\JobDispute;
use App\Models\User;
use App\Services\Artisan\StrikeService;
use App\Services\Payments\CancellationContextBuilder;
use App\Services\Payments\DisputeResolutionService;
use App\Services\Payments\RefundRuleEngine;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentPlanTwoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function superAdmin(): \App\Models\Admin
    {
        return \App\Models\Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();
    }

    public function test_full_refund_rule_when_cancelled_early(): void
    {
        $customer = User::factory()->create();
        $job = $this->jobWithEscrow($customer, heldKobo: 50000, scheduledInHours: 12);

        $ctx = app(CancellationContextBuilder::class)->build($job, CancellationParty::Customer);
        $quote = app(RefundRuleEngine::class)->evaluate($ctx);

        $this->assertSame('full_refund', $quote->ruleApplied->value);
        $this->assertSame(50000, $quote->customerRefundKobo);
    }

    public function test_late_cancel_rule_forfeits_booking_fee(): void
    {
        $customer = User::factory()->create();
        $job = $this->jobWithEscrow($customer, heldKobo: 50000, scheduledInHours: 2);

        $ctx = app(CancellationContextBuilder::class)->build($job, CancellationParty::Customer);
        $quote = app(RefundRuleEngine::class)->evaluate($ctx);

        $this->assertSame('late_cancel', $quote->ruleApplied->value);
        $this->assertGreaterThan(0, $quote->bookingFeeForfeitedKobo);
        $this->assertLessThan(50000, $quote->customerRefundKobo);
    }

    public function test_single_strike_suspends_for_configured_hours(): void
    {
        config([
            'cancellation_refunds.strike_suspension_hours_min' => 5,
            'cancellation_refunds.strike_suspension_hours_max' => 5,
            'cancellation_refunds.strike_suspension_hours_default' => 5,
        ]);

        $user = User::factory()->create();
        $profile = ArtisanProfile::factory()->create([
            'user_id' => $user->id,
            'profile_status' => 'approved',
        ]);

        $strike = app(StrikeService::class)->addStrike(
            $profile,
            'artisan_cancel',
            'Test strike',
            null,
        );

        $profile->refresh();
        $this->assertSame('suspended', $profile->profile_status);
        $this->assertNotNull($profile->suspended_until);
        $this->assertTrue($profile->suspended_until->greaterThan(now()->addHours(4)));
        $this->assertSame(StrikeStatus::Active, $strike->status);
    }

    public function test_strikes_stack_hours(): void
    {
        config([
            'cancellation_refunds.strike_suspension_hours_min' => 4,
            'cancellation_refunds.strike_suspension_hours_max' => 4,
        ]);

        $user = User::factory()->create();
        $profile = ArtisanProfile::factory()->create([
            'user_id' => $user->id,
            'profile_status' => 'approved',
        ]);

        app(StrikeService::class)->addStrike($profile, 'artisan_cancel', 'First', null);
        $firstUntil = $profile->fresh()->suspended_until;

        app(StrikeService::class)->addStrike($profile->fresh(), 'artisan_cancel', 'Second', null);
        $secondUntil = $profile->fresh()->suspended_until;

        $this->assertTrue($secondUntil->greaterThan($firstUntil));
        $this->assertTrue($secondUntil->greaterThan(now()->addHours(7)));
    }

    public function test_auto_reinstate_after_expiry(): void
    {
        $user = User::factory()->create();
        $profile = ArtisanProfile::factory()->create([
            'user_id' => $user->id,
            'profile_status' => 'suspended',
            'suspended_until' => now()->subMinute(),
            'is_available' => false,
        ]);

        $reinstated = app(StrikeService::class)->reinstateIfExpired($profile);
        $this->assertTrue($reinstated);
        $this->assertSame('approved', $profile->fresh()->profile_status);
        $this->assertNull($profile->fresh()->suspended_until);
    }

    public function test_cancel_quote_api_returns_preview(): void
    {
        $customer = User::factory()->create();
        $job = $this->jobWithEscrow($customer, heldKobo: 30000, scheduledInHours: 10);

        $response = $this->actingAs($customer)->getJson('/api/v1/jobs/'.$job->uuid.'/cancel/quote');
        $response->assertOk()
            ->assertJsonPath('data.rule_applied', 'full_refund')
            ->assertJsonPath('data.customer_refund_kobo', 30000);
    }

    public function test_recurring_payment_service_charges_wallet(): void
    {
        $country = \App\Models\Country::query()->create([
            'name' => 'Nigeria', 'code' => 'NG', 'phone_code' => '+234',
            'currency_code' => 'NGN', 'currency_symbol' => 'N', 'is_active' => true, 'sort_order' => 0,
        ]);
        $state = \App\Models\State::query()->create([
            'country_id' => $country->id, 'name' => 'Lagos', 'code' => 'LA', 'is_active' => true,
        ]);
        $lga = \App\Models\Lga::query()->create(['state_id' => $state->id, 'name' => 'Ikeja', 'is_active' => true]);
        $cat = \App\Models\ServiceCategory::query()->create([
            'name' => 'Cleaning', 'slug' => 'cleaning-p2', 'is_active' => true, 'sort_order' => 1,
        ]);
        $service = \App\Models\Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Deep cleaning',
            'slug' => 'deep-cleaning-p2',
            'price' => 10000,
            'avg_hours' => 3,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $customer = User::factory()->create();
        $wallet = app(WalletProvisioner::class)->forUser($customer);
        app(WalletLedgerService::class)->creditAvailable(
            wallet: $wallet,
            amountKobo: 2_000_000,
            type: WalletTransactionType::TopUp,
            idempotencyKey: 'test:recurring:topup',
        );

        $job = Job::query()->create([
            'customer_id' => $customer->id,
            'title' => 'Recurring source',
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'street_address' => '12 Test Street',
            'publication_status' => JobPublicationStatus::Published,
            'assignment_mode' => JobAssignmentMode::Broadcast,
            'status' => JobStatus::Completed,
            'agreed_price' => 10000,
        ]);

        $plan = \App\Models\RecurringPlan::query()->create([
            'customer_id' => $customer->id,
            'original_job_id' => $job->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'street_address' => '12 Test Street',
            'agreed_price' => 10000,
            'billing_amount' => 10000,
            'billing_frequency' => \App\Enums\RecurringBillingFrequency::Weekly,
            'frequency' => \App\Enums\RecurringFrequency::Weekly,
            'days_of_week' => [1],
            'preferred_time' => '09:00:00',
            'remind_before_days' => 1,
            'allow_artisan_replacement' => true,
            'status' => \App\Enums\RecurringPlanStatus::Active,
            'anchor_date' => now()->toDateString(),
            'next_occurrence_date' => now()->toDateString(),
        ]);

        $period = \App\Models\RecurringBillingPeriod::query()->create([
            'recurring_plan_id' => $plan->id,
            'period_start' => now()->toDateString(),
            'period_end' => now()->addWeek()->toDateString(),
            'total_amount' => 10000,
            'booking_fee' => 200,
            'payment_status' => \App\Enums\RecurringBillingPeriodStatus::Pending,
        ]);

        $charged = app(\App\Services\Payments\RecurringPaymentService::class)->chargeDuePeriod($period);
        $this->assertTrue($charged);
        $this->assertSame(\App\Enums\RecurringBillingPeriodStatus::Paid, $period->fresh()->payment_status);
    }

    public function test_artisan_cancel_issues_strike_via_executor(): void
    {
        config([
            'cancellation_refunds.strike_suspension_hours_min' => 5,
            'cancellation_refunds.strike_suspension_hours_max' => 5,
        ]);

        $customer = User::factory()->create();
        $artisanUser = User::factory()->create();
        $profile = ArtisanProfile::factory()->create([
            'user_id' => $artisanUser->id,
            'profile_status' => 'approved',
        ]);

        $job = $this->jobWithEscrow($customer, heldKobo: 40000, scheduledInHours: 10);
        $job->update(['artisan_id' => $artisanUser->id]);

        $result = app(\App\Services\Jobs\JobCancellationOrchestrator::class)->cancel(
            $job,
            $artisanUser,
            \App\Enums\CancellationReasonCode::ArtisanScheduleConflict,
            'Cannot make it',
            CancellationParty::Artisan,
        );

        $this->assertSame('artisan_cancel', $result['quote']->ruleApplied->value);
        $this->assertSame('suspended', $profile->fresh()->profile_status);
        $this->assertSame(1, \App\Models\ArtisanStrike::query()->where('artisan_profile_id', $profile->id)->count());
    }

    public function test_admin_clear_strike_recalculates_suspension(): void
    {
        config([
            'cancellation_refunds.strike_suspension_hours_min' => 4,
            'cancellation_refunds.strike_suspension_hours_max' => 4,
        ]);

        $user = User::factory()->create();
        $profile = ArtisanProfile::factory()->create([
            'user_id' => $user->id,
            'profile_status' => 'approved',
        ]);

        $first = app(StrikeService::class)->addStrike($profile, 'artisan_cancel', 'First', null);
        app(StrikeService::class)->addStrike($profile->fresh(), 'artisan_cancel', 'Second', null);
        $this->assertSame(2, $profile->fresh()->active_strike_count);

        $admin = $this->superAdmin();
        $this->actingAs($admin, 'admin')
            ->delete(route('admin.artisans.strikes.destroy', ['artisan' => $profile->id, 'strike' => $first->id]), [
                'clear_reason' => 'Overturned on review',
            ])
            ->assertRedirect();

        $profile->refresh();
        $first->refresh();
        $second = ArtisanStrike::query()
            ->where('artisan_profile_id', $profile->id)
            ->where('id', '!=', $first->id)
            ->firstOrFail();

        $this->assertSame(StrikeStatus::Cleared, $first->status);
        $this->assertSame(1, $profile->active_strike_count);
        $this->assertSame('suspended', $profile->profile_status);
        $this->assertTrue($profile->suspended_until?->equalTo($second->suspended_until) ?? false);
    }

    public function test_dispute_resolution_full_refund_customer(): void
    {
        $customer = User::factory()->create();
        $job = $this->jobWithEscrow($customer, heldKobo: 35000, scheduledInHours: 8);
        $job->update(['status' => JobStatus::Disputed]);

        $dispute = JobDispute::query()->create([
            'job_id' => $job->id,
            'raised_by_user_id' => $customer->id,
            'status' => \App\Enums\JobDisputeStatus::Open,
            'title' => 'Quality issue',
            'description' => 'Work incomplete',
        ]);

        $admin = $this->superAdmin();
        $payment = JobPayment::query()->where('job_id', $job->id)->firstOrFail();
        $wallet = $payment->customerWallet;

        $result = app(DisputeResolutionService::class)->resolve(
            dispute: $dispute,
            admin: $admin,
            outcome: 'full_refund_customer',
        );

        $this->assertNotEmpty($result['tx_ids']);
        $this->assertSame(35000, (int) $wallet->fresh()->available_kobo);
        $this->assertSame(0, (int) $wallet->fresh()->escrow_kobo);
        $this->assertSame(\App\Enums\JobEscrowStatus::Refunded, $payment->fresh()->escrow_status);
    }

    private function jobWithEscrow(User $customer, int $heldKobo, int $scheduledInHours): Job
    {
        $wallet = app(WalletProvisioner::class)->forUser($customer);
        app(WalletLedgerService::class)->creditAvailable(
            wallet: $wallet,
            amountKobo: $heldKobo,
            type: WalletTransactionType::TopUp,
            idempotencyKey: 'test:topup:'.$customer->id,
        );

        $job = Job::query()->create([
            'customer_id' => $customer->id,
            'title' => 'Test job',
            'publication_status' => JobPublicationStatus::Published,
            'assignment_mode' => JobAssignmentMode::Broadcast,
            'status' => JobStatus::Accepted,
            'agreed_price' => $heldKobo / 100,
            'scheduled_at' => Carbon::now()->addHours($scheduledInHours),
        ]);

        JobPayment::query()->create([
            'job_id' => $job->id,
            'customer_wallet_id' => $wallet->id,
            'escrow_status' => JobEscrowStatus::DepositHeld,
            'service_amount_kobo' => $heldKobo,
            'booking_fee_kobo' => (int) round($heldKobo * 0.025),
            'deposit_held_kobo' => $heldKobo,
            'held_at' => now(),
        ]);

        app(WalletLedgerService::class)->moveToEscrow(
            wallet: $wallet->fresh(),
            amountKobo: $heldKobo,
            type: WalletTransactionType::EscrowHold,
            reference: $job,
            idempotencyKey: 'test:escrow:'.$job->id,
        );

        return $job->fresh();
    }
}
