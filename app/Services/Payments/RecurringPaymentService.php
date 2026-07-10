<?php

namespace App\Services\Payments;

use App\Enums\RecurringBillingPeriodStatus;
use App\Enums\WalletTransactionType;
use App\Models\RecurringBillingPeriod;
use App\Models\RecurringPlan;
use App\Models\User;
use App\Notifications\Payments\RecurringBillingDueNotification;
use App\Notifications\Payments\RecurringBillingFailedNotification;
use App\Services\Notifications\PersistInboxThenPushNotifier;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use Illuminate\Support\Facades\DB;

class RecurringPaymentService
{
    public function __construct(
        private WalletProvisioner $wallets,
        private WalletLedgerService $ledger,
        private PaymentAuditLogger $audit,
    ) {}

    public function chargeDuePeriod(RecurringBillingPeriod $period): bool
    {
        $plan = $period->plan;
        if (! $plan || ! $plan->customer) {
            return false;
        }

        if ($period->payment_status === RecurringBillingPeriodStatus::Paid) {
            return true;
        }

        $customer = $plan->customer;
        $wallet = $this->wallets->forUser($customer);
        $feePercent = (float) config('cancellation_refunds.recurring_fee_percent', 2.0);
        $totalNgn = (float) $period->total_amount;
        $feeNgn = round($totalNgn * $feePercent / 100, 2);
        $chargeKobo = (int) round(($totalNgn + $feeNgn) * 100);

        if ($wallet->available_kobo < $chargeKobo) {
            $period->update(['payment_status' => RecurringBillingPeriodStatus::Failed]);
            PersistInboxThenPushNotifier::send($customer, new RecurringBillingFailedNotification($period));

            return false;
        }

        return DB::transaction(function () use ($period, $wallet, $chargeKobo, $customer, $plan): bool {
            $this->ledger->debitAvailable(
                wallet: $wallet,
                amountKobo: $chargeKobo,
                type: WalletTransactionType::RecurringBilling,
                reference: $period,
                idempotencyKey: 'recurring:period:'.$period->id,
                metadata: ['plan_id' => $plan->id],
            );

            $period->update(['payment_status' => RecurringBillingPeriodStatus::Paid]);
            $this->audit->log('recurring.charged', $period, null, ['amount_kobo' => $chargeKobo]);

            return true;
        });
    }

    public function notifyDuePeriods(int $daysAhead = 3): int
    {
        $target = now()->addDays($daysAhead)->toDateString();
        $count = 0;

        RecurringBillingPeriod::query()
            ->where('payment_status', RecurringBillingPeriodStatus::Pending)
            ->whereDate('period_start', $target)
            ->with('plan.customer')
            ->chunkById(50, function ($periods) use (&$count): void {
                foreach ($periods as $period) {
                    $customer = $period->plan?->customer;
                    if ($customer instanceof User) {
                        PersistInboxThenPushNotifier::send($customer, new RecurringBillingDueNotification($period));
                        ++$count;
                    }
                }
            });

        return $count;
    }

    public function processDuePeriods(): int
    {
        $today = now()->toDateString();
        $charged = 0;

        RecurringBillingPeriod::query()
            ->where('payment_status', RecurringBillingPeriodStatus::Pending)
            ->whereDate('period_start', '<=', $today)
            ->chunkById(50, function ($periods) use (&$charged): void {
                foreach ($periods as $period) {
                    if ($this->chargeDuePeriod($period)) {
                        ++$charged;
                    }
                }
            });

        return $charged;
    }
}
