<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\RecurringBillingFrequency;
use App\Enums\RecurringBillingPeriodStatus;
use App\Enums\RecurringPlanStatus;
use App\Enums\WalletTransactionType;
use App\Models\Country;
use App\Models\Lga;
use App\Models\Job;
use App\Models\RecurringBillingPeriod;
use App\Models\RecurringPlan;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Payments\RecurringPaymentService;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RecurringPaymentPrefundTest extends TestCase
{
    use RefreshDatabase;

    public function test_notify_due_periods_prefunds_booking_fee_before_service_at_t_minus_2(): void
    {
        Carbon::setTestNow('2026-07-20');

        $customer = User::factory()->create();
        $wallet = app(WalletProvisioner::class)->forUser($customer);
        app(WalletLedgerService::class)->creditAvailable(
            wallet: $wallet,
            amountKobo: 2_000_000,
            type: WalletTransactionType::TopUp,
            idempotencyKey: 'test:recurring:prefund',
        );

        [$service, $country, $state, $lga] = $this->seedService();

        $sourceJob = Job::query()->create([
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'service_category_id' => $service->service_category_id,
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'street_address' => '12 Test Street',
            'title' => 'Recurring source',
            'publication_status' => \App\Enums\JobPublicationStatus::Published,
            'status' => \App\Enums\JobStatus::Completed,
            'agreed_price' => 10000,
        ]);

        $plan = RecurringPlan::query()->create([
            'customer_id' => $customer->id,
            'original_job_id' => $sourceJob->id,
            'service_id' => $service->id,
            'service_category_id' => $service->service_category_id,
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'street_address' => '12 Test Street',
            'agreed_price' => 10000,
            'billing_amount' => 10000,
            'billing_frequency' => RecurringBillingFrequency::Weekly,
            'frequency' => \App\Enums\RecurringFrequency::Weekly,
            'days_of_week' => [3],
            'preferred_time' => '09:00:00',
            'remind_before_days' => 2,
            'allow_artisan_replacement' => true,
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

        app(RecurringPaymentService::class)->notifyDuePeriods(2);

        $wallet = $wallet->fresh();
        // Fee-only mode: only booking fee is prefunded (₦250 = 25_000 kobo).
        $this->assertSame(25_000, $wallet->escrow_kobo);
        $this->assertSame(1_975_000, $wallet->available_kobo);

        $bookingPrefund = WalletTransaction::query()
            ->where('wallet_id', $wallet->id)
            ->where('metadata->hold_type', 'booking_fee')
            ->exists();
        $servicePrefund = WalletTransaction::query()
            ->where('wallet_id', $wallet->id)
            ->where('metadata->hold_type', 'service')
            ->exists();

        $this->assertTrue($bookingPrefund);
        $this->assertFalse($servicePrefund);
    }

    /**
     * @return array{0: Service}
     */
    private function seedService(): array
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
            'name' => 'Cleaning', 'slug' => 'cleaning-prefund', 'is_active' => true, 'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Deep cleaning',
            'slug' => 'deep-cleaning-prefund',
            'price' => 10000,
            'avg_hours' => 3,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        return [$service, $country, $state, $lga];
    }
}
