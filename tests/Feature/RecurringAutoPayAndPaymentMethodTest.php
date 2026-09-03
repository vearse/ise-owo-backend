<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\RecurringBillingFrequency;
use App\Enums\RecurringBillingPeriodStatus;
use App\Enums\RecurringFrequency;
use App\Enums\RecurringPlanStatus;
use App\Enums\UserType;
use App\Enums\WalletTransactionType;
use App\Models\Country;
use App\Models\Job;
use App\Models\Lga;
use App\Models\PaymentGatewayTransaction;
use App\Models\RecurringBillingPeriod;
use App\Models\RecurringPlan;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Payments\RecurringPaymentService;
use App\Services\Recurring\RecurringBillingPeriodService;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class RecurringAutoPayAndPaymentMethodTest extends TestCase
{
    use RefreshDatabase;

    private const PAYSTACK_SECRET = 'sk_test_recurring_autopay';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        config([
            'services.paystack.secret' => self::PAYSTACK_SECRET,
            'payments.top_up_callback_url' => 'https://iseowoapp.com/wallet/top-up/callback',
            'payments.min_top_up_kobo' => 50_000,
            'payments.recurring_booking_fee_percent' => 2.5,
        ]);
    }

    public function test_create_with_auto_payment_requires_saved_card(): void
    {
        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob(funded: true);

        $this->actingAs($customer)->postJson('/api/v1/recurring-plans', [
            'original_job_uuid' => $job->uuid,
            'frequency' => 'weekly',
            'days_of_week' => [1, 3],
            'preferred_time' => '09:00',
            'agreed_price' => 10000,
            'auto_payment' => true,
            'billing_frequency' => 'weekly',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['auto_payment']);
    }

    public function test_create_without_auto_payment_holds_publish_fee_from_wallet(): void
    {
        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob(funded: true);

        $create = $this->actingAs($customer)->postJson('/api/v1/recurring-plans', [
            'original_job_uuid' => $job->uuid,
            'frequency' => 'weekly',
            'days_of_week' => [1, 3],
            'preferred_time' => '09:00',
            'agreed_price' => 10000,
            'auto_payment' => false,
            'billing_frequency' => 'weekly',
        ]);

        $create->assertCreated();
        $plan = RecurringPlan::query()->where('uuid', $create->json('data.plan.uuid'))->firstOrFail();

        $hold = WalletTransaction::query()
            ->where('idempotency_key', 'recurring:plan:'.$plan->id.':publish_fee')
            ->first();

        $this->assertNotNull($hold);
        $this->assertSame(25_000, (int) $hold->amount_kobo);

        $wallet = app(WalletProvisioner::class)->forUser($customer)->fresh();
        $this->assertSame(25_000, (int) $wallet->escrow_kobo);
    }

    public function test_create_without_auto_payment_fails_when_wallet_insufficient(): void
    {
        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob(funded: false);

        $this->actingAs($customer)->postJson('/api/v1/recurring-plans', [
            'original_job_uuid' => $job->uuid,
            'frequency' => 'weekly',
            'days_of_week' => [1, 3],
            'preferred_time' => '09:00',
            'agreed_price' => 10000,
            'auto_payment' => false,
            'billing_frequency' => 'weekly',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['wallet']);
    }

    public function test_fee_only_charge_pauses_plan_on_insufficient_wallet(): void
    {
        Carbon::setTestNow('2026-07-22');
        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob(funded: false);

        $plan = RecurringPlan::query()->create([
            'customer_id' => $customer->id,
            'original_job_id' => $job->id,
            'service_id' => $job->service_id,
            'service_category_id' => $job->service_category_id,
            'country_id' => $job->country_id,
            'state_id' => $job->state_id,
            'lga_id' => $job->lga_id,
            'street_address' => '12 Demo Street',
            'agreed_price' => 10000,
            'billing_amount' => 10000,
            'billing_frequency' => RecurringBillingFrequency::Weekly,
            'frequency' => RecurringFrequency::Weekly,
            'days_of_week' => [3],
            'preferred_time' => '09:00:00',
            'auto_payment' => false,
            'status' => RecurringPlanStatus::Active,
            'anchor_date' => '2026-07-22',
            'next_occurrence_date' => '2026-07-22',
        ]);

        $period = RecurringBillingPeriod::query()->create([
            'recurring_plan_id' => $plan->id,
            'period_start' => '2026-07-22',
            'period_end' => '2026-07-28',
            'total_amount' => 10000,
            'booking_fee' => 250,
            'payment_status' => RecurringBillingPeriodStatus::Pending,
        ]);

        $ok = app(RecurringPaymentService::class)->chargeDuePeriod($period);

        $this->assertFalse($ok);
        $this->assertSame(RecurringBillingPeriodStatus::Failed, $period->fresh()->payment_status);
        $this->assertSame(RecurringPlanStatus::Paused, $plan->fresh()->status);
        $this->assertSame('billing_failed', $plan->fresh()->stopped_reason);
    }

    public function test_fee_only_charge_debits_booking_fee_only(): void
    {
        Carbon::setTestNow('2026-07-22');
        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob(funded: true);

        $plan = RecurringPlan::query()->create([
            'customer_id' => $customer->id,
            'original_job_id' => $job->id,
            'service_id' => $job->service_id,
            'service_category_id' => $job->service_category_id,
            'country_id' => $job->country_id,
            'state_id' => $job->state_id,
            'lga_id' => $job->lga_id,
            'street_address' => '12 Demo Street',
            'agreed_price' => 10000,
            'billing_amount' => 10000,
            'billing_frequency' => RecurringBillingFrequency::Weekly,
            'frequency' => RecurringFrequency::Weekly,
            'days_of_week' => [3],
            'preferred_time' => '09:00:00',
            'auto_payment' => false,
            'status' => RecurringPlanStatus::Active,
            'anchor_date' => '2026-07-22',
            'next_occurrence_date' => '2026-07-22',
        ]);

        $period = RecurringBillingPeriod::query()->create([
            'recurring_plan_id' => $plan->id,
            'period_start' => '2026-07-22',
            'period_end' => '2026-07-28',
            'total_amount' => 10000,
            'booking_fee' => 250,
            'payment_status' => RecurringBillingPeriodStatus::Pending,
        ]);

        $before = (int) app(WalletProvisioner::class)->forUser($customer)->available_kobo;
        $ok = app(RecurringPaymentService::class)->chargeDuePeriod($period->fresh(['plan.customer']));

        $this->assertTrue($ok);
        $this->assertSame(RecurringBillingPeriodStatus::Paid, $period->fresh()->payment_status);
        $after = (int) app(WalletProvisioner::class)->forUser($customer)->fresh()->available_kobo;
        $this->assertSame(25_000, $before - $after);
    }

    public function test_save_card_initialize_and_verify_persists_reusable_method(): void
    {
        $user = User::factory()->create([
            'user_type' => UserType::User,
            'pin_hash' => '123456',
            'email' => 'carduser@example.com',
        ]);
        app(WalletProvisioner::class)->forUser($user);

        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'reference' => 'SC-SAVECARDTEST01',
                    'authorization_url' => 'https://checkout.paystack.com/save',
                ],
            ], 200),
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                    'amount' => 50_000,
                    'reference' => 'SC-SAVECARDTEST01',
                    'paid_at' => now()->toIso8601String(),
                    'authorization' => [
                        'authorization_code' => 'AUTH_test_reusable',
                        'last4' => '4081',
                        'brand' => 'visa',
                        'bank' => 'Test Bank',
                        'exp_month' => 12,
                        'exp_year' => 2030,
                        'reusable' => true,
                        'signature' => 'SIG_test_card_1',
                    ],
                    'customer' => ['email' => 'carduser@example.com'],
                ],
            ], 200),
        ]);

        $init = $this->actingAs($user)->postJson('/api/v1/payment-methods/initialize', [
            'idempotency_key' => 'save-card-1',
            'callback_url' => 'https://iseowoapp.com/wallet/payment-methods/callback',
        ]);

        $init->assertCreated();
        $reference = $init->json('data.reference');

        $verify = $this->actingAs($user)->postJson("/api/v1/payment-methods/{$reference}/verify");
        $verify->assertCreated()
            ->assertJsonPath('data.payment_method.last4', '4081')
            ->assertJsonPath('data.payment_method.is_default', true);

        $this->assertDatabaseHas('customer_payment_methods', [
            'user_id' => $user->id,
            'last4' => '4081',
            'signature' => 'SIG_test_card_1',
            'is_default' => 1,
        ]);

        $wallet = app(WalletProvisioner::class)->forUser($user)->fresh();
        $this->assertSame(50_000, (int) $wallet->available_kobo);
    }

    public function test_save_card_rejects_non_reusable_authorization(): void
    {
        $user = User::factory()->create([
            'user_type' => UserType::User,
            'pin_hash' => '123456',
            'email' => 'noreuse@example.com',
        ]);
        app(WalletProvisioner::class)->forUser($user);

        $tx = PaymentGatewayTransaction::query()->create([
            'wallet_id' => app(WalletProvisioner::class)->forUser($user)->id,
            'driver' => 'paystack',
            'purpose' => 'save_card',
            'idempotency_key' => 'save-non-reusable',
            'reference' => 'SC-NONREUSE01',
            'amount_kobo' => 50_000,
            'status' => 'pending',
            'metadata' => [
                'gross_amount_kobo' => 50_000,
                'fee_kobo' => 0,
                'purpose' => 'save_card',
            ],
        ]);

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'status' => 'success',
                    'amount' => 50_000,
                    'reference' => $tx->reference,
                    'authorization' => [
                        'authorization_code' => 'AUTH_not_reusable',
                        'last4' => '1111',
                        'reusable' => false,
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($user)->postJson("/api/v1/payment-methods/{$tx->reference}/verify")
            ->assertStatus(422);
    }

    public function test_ensure_upcoming_periods_creates_next_period(): void
    {
        Carbon::setTestNow('2026-08-01');
        ['customer' => $customer, 'job' => $job] = $this->customerWithCompletedJob(funded: true);

        $plan = RecurringPlan::query()->create([
            'customer_id' => $customer->id,
            'original_job_id' => $job->id,
            'service_id' => $job->service_id,
            'service_category_id' => $job->service_category_id,
            'country_id' => $job->country_id,
            'state_id' => $job->state_id,
            'lga_id' => $job->lga_id,
            'street_address' => '12 Demo Street',
            'agreed_price' => 10000,
            'billing_amount' => 10000,
            'billing_frequency' => RecurringBillingFrequency::Weekly,
            'frequency' => RecurringFrequency::Weekly,
            'days_of_week' => [3],
            'preferred_time' => '09:00:00',
            'auto_payment' => false,
            'status' => RecurringPlanStatus::Active,
            'anchor_date' => '2026-07-01',
            'next_occurrence_date' => '2026-08-01',
            'next_billing_date' => '2026-07-30',
        ]);

        RecurringBillingPeriod::query()->create([
            'recurring_plan_id' => $plan->id,
            'period_start' => '2026-07-23',
            'period_end' => '2026-07-29',
            'total_amount' => 10000,
            'booking_fee' => 250,
            'payment_status' => RecurringBillingPeriodStatus::Paid,
        ]);

        $created = app(RecurringBillingPeriodService::class)->ensureUpcomingPeriodsForActivePlans();
        $this->assertSame(1, $created);
        $this->assertSame(2, RecurringBillingPeriod::query()->where('recurring_plan_id', $plan->id)->count());
    }

    /**
     * @return array{customer: User, job: Job}
     */
    private function customerWithCompletedJob(bool $funded = true): array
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
            'name' => 'Cleaning', 'slug' => 'cleaning-autopay-test', 'is_active' => true, 'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Deep cleaning',
            'slug' => 'deep-cleaning-autopay-test',
            'price' => 10000,
            'avg_hours' => 3,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $customer = User::factory()->create(['user_type' => UserType::User, 'pin_hash' => '123456']);
        $wallet = app(WalletProvisioner::class)->forUser($customer);
        if ($funded) {
            app(WalletLedgerService::class)->creditAvailable(
                wallet: $wallet,
                amountKobo: 5_000_000,
                type: WalletTransactionType::TopUp,
                idempotencyKey: 'test:autopay:seed:'.$customer->id,
            );
        }

        $job = Job::query()->create([
            'title' => 'Deep cleaning',
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'street_address' => '12 Demo Street',
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Completed,
            'completed_at' => now(),
            'agreed_price' => 10000,
            'offered_price' => 10000,
            'scheduled_date' => now()->toDateString(),
            'scheduled_time' => '09:00',
            'price_type' => 'fixed',
        ]);

        return ['customer' => $customer, 'job' => $job];
    }
}
