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
use App\Services\Recurring\RecurringBillingPeriodService;
use App\Services\Recurring\RecurringPlanService;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecurringPaymentService
{
    public function __construct(
        private WalletProvisioner $wallets,
        private WalletLedgerService $ledger,
        private PaymentAuditLogger $audit,
        private WalletBalanceNotifier $walletBalanceNotifier,
        private FeeQuoteService $fees,
        private CustomerPaymentMethodService $paymentMethods,
        private RecurringBillingPeriodService $billingPeriods,
    ) {}

    public function holdPublishFeeForPlan(RecurringPlan $plan, User $customer): void
    {
        if ((int) $plan->customer_id !== (int) $customer->id) {
            abort(403);
        }

        $amountNgn = (float) ($plan->billing_amount ?? $plan->agreed_price ?? 0);
        $quote = $this->fees->quoteFromServiceAmountNgn($amountNgn, true);
        $bookingFeeKobo = (int) $quote['booking_fee_kobo'];

        if ($bookingFeeKobo <= 0) {
            return;
        }

        $wallet = $this->wallets->forUser($customer);
        $idempotencyKey = $this->publishFeeIdempotencyKey($plan);

        if ($this->hasWalletTx($wallet->id, $idempotencyKey)) {
            return;
        }

        $this->ensureWalletCanFund($wallet, $bookingFeeKobo);

        $this->ledger->moveToEscrow(
            wallet: $wallet,
            amountKobo: $bookingFeeKobo,
            type: WalletTransactionType::EscrowHold,
            reference: $plan,
            idempotencyKey: $idempotencyKey,
            metadata: [
                'plan_id' => $plan->id,
                'plan_uuid' => $plan->uuid,
                'phase' => 'publish',
                'hold_type' => 'booking_fee',
                'payment_protection' => true,
                'label' => 'Recurring publish fee — payment protection',
            ],
        );

        $this->audit->log('recurring.publish_fee_held', $plan, $customer, [
            'amount_kobo' => $bookingFeeKobo,
        ]);
    }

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
        $autoPayment = (bool) $plan->auto_payment;
        $chargeKobo = $this->chargeAmountKobo($period, $autoPayment);
        $publishFeePrefund = ! $autoPayment && $this->unusedPublishFeePrefundKobo($plan, $wallet->id, $period);
        $prefundedKobo = $this->prefundedAmountKobo($period, $wallet->id, $autoPayment) + $publishFeePrefund;

        if ($autoPayment) {
            $remainingAfterPrefund = max(0, $chargeKobo - $prefundedKobo);
            if ($remainingAfterPrefund > 0) {
                $method = $this->paymentMethods->defaultForUser($customer);
                if (! $method) {
                    return $this->failPeriodAndPause($period, $customer, $wallet, $chargeKobo);
                }

                try {
                    $this->paymentMethods->chargeAuthorizationToWallet(
                        user: $customer,
                        method: $method,
                        amountKobo: $remainingAfterPrefund,
                        idempotencyKey: 'recurring:card:period:'.$period->id,
                        metadata: [
                            'plan_id' => $plan->id,
                            'period_id' => $period->id,
                        ],
                    );
                } catch (\Throwable) {
                    return $this->failPeriodAndPause($period, $customer, $wallet, $chargeKobo);
                }

                $wallet = $wallet->fresh() ?? $wallet;
            }
        } elseif ($prefundedKobo < $chargeKobo && $wallet->available_kobo < ($chargeKobo - $prefundedKobo)) {
            return $this->failPeriodAndPause($period, $customer, $wallet, $chargeKobo);
        }

        try {
            return DB::transaction(function () use ($period, $wallet, $chargeKobo, $customer, $plan, $prefundedKobo, $autoPayment, $publishFeePrefund): bool {
                $wallet = $wallet->fresh() ?? $wallet;
                $remaining = $chargeKobo;

                if ($publishFeePrefund > 0) {
                    $fromPublish = min($publishFeePrefund, $remaining);
                    $this->ledger->releaseFromEscrow(
                        wallet: $wallet,
                        amountKobo: $fromPublish,
                        type: WalletTransactionType::RecurringBilling,
                        reference: $period,
                        idempotencyKey: $this->publishFeeSettleIdempotencyKey($plan),
                        metadata: [
                            'plan_id' => $plan->id,
                            'from_publish_fee' => true,
                            'fee_only' => true,
                        ],
                    );
                    $remaining -= $fromPublish;
                }

                $periodPrefund = max(0, $prefundedKobo - $publishFeePrefund);
                if ($periodPrefund > 0 && $remaining > 0) {
                    $fromEscrow = min($periodPrefund, $remaining);
                    $this->ledger->releaseFromEscrow(
                        wallet: $wallet,
                        amountKobo: $fromEscrow,
                        type: WalletTransactionType::RecurringBilling,
                        reference: $period,
                        idempotencyKey: $this->chargeIdempotencyKey($period).':escrow',
                        metadata: [
                            'plan_id' => $plan->id,
                            'from_prefund' => true,
                            'fee_only' => ! $autoPayment,
                        ],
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
                        metadata: [
                            'plan_id' => $plan->id,
                            'fee_only' => ! $autoPayment,
                            'auto_payment' => $autoPayment,
                        ],
                    );
                }

                $period->update(['payment_status' => RecurringBillingPeriodStatus::Paid]);
                $this->audit->log('recurring.charged', $period, null, [
                    'amount_kobo' => $chargeKobo,
                    'auto_payment' => $autoPayment,
                    'fee_only' => ! $autoPayment,
                ]);
                PersistInboxThenPushNotifier::send($customer, new RecurringBillingPaidNotification($period));

                return true;
            });
        } catch (\Throwable) {
            return $this->failPeriodAndPause($period, $customer, $wallet, $chargeKobo);
        }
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

                    $plan = $period->plan;
                    $autoPayment = (bool) ($plan?->auto_payment);
                    $wallet = $this->wallets->forUser($customer);
                    $bookingFeeKobo = $this->bookingFeeKobo($period);
                    $serviceKobo = $autoPayment ? $this->serviceAmountKobo($period) : 0;
                    $chargeKobo = $bookingFeeKobo + $serviceKobo;
                    $prefunded = false;

                    if ($bookingFeeKobo > 0 && ! $autoPayment) {
                        if ($wallet->available_kobo < $bookingFeeKobo && ! $this->hasPublishFeePrefund($plan, $wallet->id)) {
                            $this->walletBalanceNotifier->notifyInsufficientForCharge($customer, $wallet, $bookingFeeKobo);
                        } else {
                            $prefunded = $this->prefundBookingFee($period, $wallet, $bookingFeeKobo) || $prefunded;
                        }
                    }

                    if ($autoPayment && $serviceKobo > 0) {
                        // Auto-pay charges the card on period_start; due notice is disclosure only.
                    } elseif (! $autoPayment && $serviceKobo > 0) {
                        $wallet = $wallet->fresh() ?? $wallet;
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
        $this->billingPeriods->ensureUpcomingPeriodsForActivePlans();

        $today = now()->toDateString();
        $charged = 0;

        RecurringBillingPeriod::query()
            ->where('payment_status', RecurringBillingPeriodStatus::Pending)
            ->whereDate('period_start', '<=', $today)
            ->with('plan.customer')
            ->chunkById(50, function ($periods) use (&$charged): void {
                foreach ($periods as $period) {
                    $plan = $period->plan;
                    if (! $plan || ! $plan->isActive()) {
                        continue;
                    }
                    if ($this->chargeDuePeriod($period)) {
                        ++$charged;
                    }
                }
            });

        return $charged;
    }

    private function failPeriodAndPause(
        RecurringBillingPeriod $period,
        User $customer,
        $wallet,
        int $chargeKobo,
    ): bool {
        $period->update(['payment_status' => RecurringBillingPeriodStatus::Failed]);
        $this->walletBalanceNotifier->notifyInsufficientForCharge($customer, $wallet, $chargeKobo);
        PersistInboxThenPushNotifier::send($customer, new RecurringBillingFailedNotification($period));

        $plan = $period->plan;
        if ($plan) {
            app(RecurringPlanService::class)->pauseDueToBillingFailure($plan);
        }

        $this->audit->log('recurring.charge_failed', $period, null, [
            'amount_kobo' => $chargeKobo,
        ]);

        return false;
    }

    private function ensureWalletCanFund($wallet, int $amountKobo): void
    {
        $wallet = $wallet->fresh() ?? $wallet;
        if ((int) $wallet->available_kobo >= $amountKobo) {
            return;
        }

        $feeNgn = Money::koboToNgn($amountKobo);
        throw ValidationException::withMessages([
            'wallet' => ["Insufficient wallet balance. Add at least ₦{$feeNgn} to continue."],
        ]);
    }

    private function prefundBookingFee(RecurringBillingPeriod $period, $wallet, int $amountKobo): bool
    {
        if ($amountKobo <= 0 || $this->hasPrefundLeg($period, $wallet->id, 'booking')) {
            return $this->hasPrefundLeg($period, $wallet->id, 'booking');
        }

        $plan = $period->plan;
        if ($plan && $this->hasPublishFeePrefund($plan, $wallet->id)) {
            // Publish hold already covers the first period fee.
            return true;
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

    private function prefundedAmountKobo(RecurringBillingPeriod $period, int $walletId, bool $autoPayment): int
    {
        $total = 0;

        if ($this->hasPrefundLeg($period, $walletId, 'booking')) {
            $total += $this->bookingFeeKobo($period);
        }

        if ($autoPayment && $this->hasPrefundLeg($period, $walletId, 'service')) {
            $total += $this->serviceAmountKobo($period);
        }

        return $total;
    }

    /**
     * Publish-time fee hold applies only to the plan's first billing period, once.
     */
    private function unusedPublishFeePrefundKobo(?RecurringPlan $plan, int $walletId, RecurringBillingPeriod $period): int
    {
        if (! $plan || ! $this->hasPublishFeePrefund($plan, $walletId)) {
            return 0;
        }
        if ($this->hasWalletTx($walletId, $this->publishFeeSettleIdempotencyKey($plan))) {
            return 0;
        }

        $firstId = RecurringBillingPeriod::query()
            ->where('recurring_plan_id', $plan->id)
            ->orderBy('period_start')
            ->orderBy('id')
            ->value('id');

        if ((int) $firstId !== (int) $period->id) {
            return 0;
        }

        return $this->bookingFeeKobo($period);
    }

    private function hasPrefundLeg(RecurringBillingPeriod $period, int $walletId, string $leg): bool
    {
        $key = $leg === 'booking'
            ? $this->prefundBookingIdempotencyKey($period)
            : $this->prefundServiceIdempotencyKey($period);

        return $this->hasWalletTx($walletId, $key);
    }

    private function hasPublishFeePrefund(?RecurringPlan $plan, int $walletId): bool
    {
        if (! $plan) {
            return false;
        }

        return $this->hasWalletTx($walletId, $this->publishFeeIdempotencyKey($plan));
    }

    private function hasWalletTx(int $walletId, string $idempotencyKey): bool
    {
        return WalletTransaction::query()
            ->where('wallet_id', $walletId)
            ->where('idempotency_key', $idempotencyKey)
            ->exists();
    }

    private function publishFeeIdempotencyKey(RecurringPlan $plan): string
    {
        return 'recurring:plan:'.$plan->id.':publish_fee';
    }

    private function publishFeeSettleIdempotencyKey(RecurringPlan $plan): string
    {
        return 'recurring:plan:'.$plan->id.':publish_fee:settle';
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

    private function chargeAmountKobo(RecurringBillingPeriod $period, bool $autoPayment): int
    {
        if ($autoPayment) {
            return $this->bookingFeeKobo($period) + $this->serviceAmountKobo($period);
        }

        return $this->bookingFeeKobo($period);
    }
}
