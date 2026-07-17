<?php

namespace App\Services\Payments;

use App\Enums\RecurringBillingPeriodStatus;
use App\Enums\WalletTransactionType;
use App\Models\RecurringBillingPeriod;
use App\Models\RecurringPlan;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Notifications\Payments\RecurringBillingDueNotification;
use App\Notifications\Payments\RecurringBillingFailedNotification;
use App\Notifications\Payments\RecurringBillingPaidNotification;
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
        private WalletBalanceNotifier $walletBalanceNotifier,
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
        $chargeKobo = $this->chargeAmountKobo($period);
        $prefunded = $this->hasPrefunded($period, $wallet->id);

        if (! $prefunded && $wallet->available_kobo < $chargeKobo) {
            $period->update(['payment_status' => RecurringBillingPeriodStatus::Failed]);
            $this->walletBalanceNotifier->notifyInsufficientForCharge($customer, $wallet, $chargeKobo);
            PersistInboxThenPushNotifier::send($customer, new RecurringBillingFailedNotification($period));

            return false;
        }

        return DB::transaction(function () use ($period, $wallet, $chargeKobo, $customer, $plan, $prefunded): bool {
            if ($prefunded) {
                $this->ledger->releaseFromEscrow(
                    wallet: $wallet,
                    amountKobo: $chargeKobo,
                    type: WalletTransactionType::RecurringBilling,
                    reference: $period,
                    idempotencyKey: $this->chargeIdempotencyKey($period),
                    metadata: ['plan_id' => $plan->id, 'from_prefund' => true],
                );
            } else {
                $this->ledger->debitAvailable(
                    wallet: $wallet,
                    amountKobo: $chargeKobo,
                    type: WalletTransactionType::RecurringBilling,
                    reference: $period,
                    idempotencyKey: $this->chargeIdempotencyKey($period),
                    metadata: ['plan_id' => $plan->id],
                );
            }

            $period->update(['payment_status' => RecurringBillingPeriodStatus::Paid]);
            $this->audit->log('recurring.charged', $period, null, ['amount_kobo' => $chargeKobo]);
            PersistInboxThenPushNotifier::send($customer, new RecurringBillingPaidNotification($period));

            return true;
        });
    }

    public function notifyDuePeriods(int $daysAhead = 1): int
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
                    if (! $customer instanceof User) {
                        continue;
                    }

                    $wallet = $this->wallets->forUser($customer);
                    $chargeKobo = $this->chargeAmountKobo($period);
                    $prefunded = false;

                    if ($wallet->available_kobo < $chargeKobo) {
                        $this->walletBalanceNotifier->notifyInsufficientForCharge($customer, $wallet, $chargeKobo);
                    } else {
                        $prefunded = $this->prefundPeriod($period, $wallet, $chargeKobo);
                    }

                    PersistInboxThenPushNotifier::send(
                        $customer,
                        new RecurringBillingDueNotification($period, $prefunded),
                    );
                    ++$count;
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

    private function prefundPeriod(RecurringBillingPeriod $period, $wallet, int $chargeKobo): bool
    {
        if ($this->hasPrefunded($period, $wallet->id)) {
            return true;
        }

        try {
            $this->ledger->moveToEscrow(
                wallet: $wallet,
                amountKobo: $chargeKobo,
                type: WalletTransactionType::RecurringBilling,
                reference: $period,
                idempotencyKey: $this->prefundIdempotencyKey($period),
                metadata: ['plan_id' => $period->recurring_plan_id, 'prefund' => true],
            );
            $this->audit->log('recurring.prefunded', $period, null, ['amount_kobo' => $chargeKobo]);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function hasPrefunded(RecurringBillingPeriod $period, int $walletId): bool
    {
        return WalletTransaction::query()
            ->where('wallet_id', $walletId)
            ->where('idempotency_key', $this->prefundIdempotencyKey($period))
            ->exists();
    }

    private function prefundIdempotencyKey(RecurringBillingPeriod $period): string
    {
        return 'recurring:prefund:period:'.$period->id;
    }

    private function chargeIdempotencyKey(RecurringBillingPeriod $period): string
    {
        return 'recurring:period:'.$period->id;
    }

    private function chargeAmountKobo(RecurringBillingPeriod $period): int
    {
        $feePercent = (float) config('cancellation_refunds.recurring_fee_percent', 2.0);
        $totalNgn = (float) $period->total_amount;
        $feeNgn = round($totalNgn * $feePercent / 100, 4);
        $totalWithFeeNgn = round($totalNgn + $feeNgn, 4);

        return (int) round($totalWithFeeNgn * 100);
    }
}
