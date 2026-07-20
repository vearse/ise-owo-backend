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
        $prefundedKobo = $this->prefundedAmountKobo($period, $wallet->id);

        if ($prefundedKobo < $chargeKobo && $wallet->available_kobo < ($chargeKobo - $prefundedKobo)) {
            $period->update(['payment_status' => RecurringBillingPeriodStatus::Failed]);
            $this->walletBalanceNotifier->notifyInsufficientForCharge($customer, $wallet, $chargeKobo);
            PersistInboxThenPushNotifier::send($customer, new RecurringBillingFailedNotification($period));

            return false;
        }

        return DB::transaction(function () use ($period, $wallet, $chargeKobo, $customer, $plan, $prefundedKobo): bool {
            $remaining = $chargeKobo;

            if ($prefundedKobo > 0) {
                $fromEscrow = min($prefundedKobo, $remaining);
                $this->ledger->releaseFromEscrow(
                    wallet: $wallet,
                    amountKobo: $fromEscrow,
                    type: WalletTransactionType::RecurringBilling,
                    reference: $period,
                    idempotencyKey: $this->chargeIdempotencyKey($period).':escrow',
                    metadata: ['plan_id' => $plan->id, 'from_prefund' => true],
                );
                $remaining -= $fromEscrow;
            }

            if ($remaining > 0) {
                $this->ledger->debitAvailable(
                    wallet: $wallet,
                    amountKobo: $remaining,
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

    public function notifyDuePeriods(int $daysAhead = 2): int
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
                    $bookingFeeKobo = $this->bookingFeeKobo($period);
                    $serviceKobo = $this->serviceAmountKobo($period);
                    $chargeKobo = $bookingFeeKobo + $serviceKobo;
                    $prefunded = false;

                    if ($bookingFeeKobo > 0) {
                        if ($wallet->available_kobo < $bookingFeeKobo) {
                            $this->walletBalanceNotifier->notifyInsufficientForCharge($customer, $wallet, $bookingFeeKobo);
                        } else {
                            $prefunded = $this->prefundBookingFee($period, $wallet, $bookingFeeKobo) || $prefunded;
                        }
                    }

                    $wallet = $wallet->fresh() ?? $wallet;
                    if ($serviceKobo > 0) {
                        if ($wallet->available_kobo < $serviceKobo) {
                            $this->walletBalanceNotifier->notifyInsufficientForCharge($customer, $wallet, $chargeKobo);
                        } else {
                            $prefunded = $this->prefundServiceAmount($period, $wallet, $serviceKobo) || $prefunded;
                        }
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

    private function prefundBookingFee(RecurringBillingPeriod $period, $wallet, int $amountKobo): bool
    {
        if ($amountKobo <= 0 || $this->hasPrefundLeg($period, $wallet->id, 'booking')) {
            return $this->hasPrefundLeg($period, $wallet->id, 'booking');
        }

        try {
            $this->ledger->moveToEscrow(
                wallet: $wallet,
                amountKobo: $amountKobo,
                type: WalletTransactionType::RecurringBilling,
                reference: $period,
                idempotencyKey: $this->prefundBookingIdempotencyKey($period),
                metadata: [
                    'plan_id' => $period->recurring_plan_id,
                    'prefund' => true,
                    'hold_type' => 'booking_fee',
                    'payment_protection' => true,
                ],
            );
            $this->audit->log('recurring.prefunded_booking_fee', $period, null, ['amount_kobo' => $amountKobo]);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function prefundServiceAmount(RecurringBillingPeriod $period, $wallet, int $amountKobo): bool
    {
        if ($amountKobo <= 0 || $this->hasPrefundLeg($period, $wallet->id, 'service')) {
            return $this->hasPrefundLeg($period, $wallet->id, 'service');
        }

        try {
            $this->ledger->moveToEscrow(
                wallet: $wallet,
                amountKobo: $amountKobo,
                type: WalletTransactionType::RecurringBilling,
                reference: $period,
                idempotencyKey: $this->prefundServiceIdempotencyKey($period),
                metadata: [
                    'plan_id' => $period->recurring_plan_id,
                    'prefund' => true,
                    'hold_type' => 'service',
                    'payment_protection' => true,
                ],
            );
            $this->audit->log('recurring.prefunded_service', $period, null, ['amount_kobo' => $amountKobo]);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function prefundedAmountKobo(RecurringBillingPeriod $period, int $walletId): int
    {
        $total = 0;

        foreach (['booking', 'service'] as $leg) {
            if ($this->hasPrefundLeg($period, $walletId, $leg)) {
                $total += $leg === 'booking'
                    ? $this->bookingFeeKobo($period)
                    : $this->serviceAmountKobo($period);
            }
        }

        return $total;
    }

    private function hasPrefundLeg(RecurringBillingPeriod $period, int $walletId, string $leg): bool
    {
        $key = $leg === 'booking'
            ? $this->prefundBookingIdempotencyKey($period)
            : $this->prefundServiceIdempotencyKey($period);

        return WalletTransaction::query()
            ->where('wallet_id', $walletId)
            ->where('idempotency_key', $key)
            ->exists();
    }

    private function prefundBookingIdempotencyKey(RecurringBillingPeriod $period): string
    {
        return 'recurring:prefund:booking:period:'.$period->id;
    }

    private function prefundServiceIdempotencyKey(RecurringBillingPeriod $period): string
    {
        return 'recurring:prefund:service:period:'.$period->id;
    }

    private function chargeIdempotencyKey(RecurringBillingPeriod $period): string
    {
        return 'recurring:period:'.$period->id;
    }

    private function bookingFeeKobo(RecurringBillingPeriod $period): int
    {
        return (int) round((float) $period->booking_fee * 100);
    }

    private function serviceAmountKobo(RecurringBillingPeriod $period): int
    {
        return (int) round((float) $period->total_amount * 100);
    }

    private function chargeAmountKobo(RecurringBillingPeriod $period): int
    {
        return $this->bookingFeeKobo($period) + $this->serviceAmountKobo($period);
    }
}
