<?php

namespace App\Services\Payments;

use App\Enums\EscrowHoldType;
use App\Enums\JobEscrowStatus;
use App\Enums\JobPaymentMethod;
use App\Enums\WalletTransactionType;
use App\Models\EscrowHold;
use App\Models\Job;
use App\Models\JobPayment;
use App\Models\JobDispute;
use App\Models\PaymentReceipt;
use App\Models\User;
use App\Notifications\Payments\EscrowReleasedNotification;
use App\Notifications\Payments\PaymentCapturedNotification;
use App\Services\Notifications\PersistInboxThenPushNotifier;
use App\Services\Artisan\ArtisanCashLimitService;
use App\Models\ArtisanProfile;
use App\Exceptions\CashLimitBlockedException;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EscrowService
{
    public function __construct(
        private WalletProvisioner $wallets,
        private WalletLedgerService $ledger,
        private FeeQuoteService $fees,
        private PromotionalBenefitService $promotions,
        private PlatformFeesPromoService $feesPromo,
        private ArtisanCashLimitService $cashLimit,
    ) {}

    public function quoteForJob(Job $job, ?float $serviceAmountNgn = null): array
    {
        $amount = $serviceAmountNgn ?? $this->resolveServiceAmountNgn($job);
        $isRecurringVisit = $job->recurring_plan_id !== null;
        $quote = $this->fees->quoteFromServiceAmountNgn($amount, $isRecurringVisit);

        $customer = $job->relationLoaded('customer') ? $job->customer : User::query()->find($job->customer_id);
        $promoWaive = $this->feesPromo->isActive() && ! $isRecurringVisit;
        $waiveFee = $promoWaive || ($customer && ! $isRecurringVisit && $this->promotions->hasFreeBookingFee($customer));
        $bookingFeeKobo = (int) $quote['booking_fee_kobo'];

        $quote['booking_fee_waived'] = $waiveFee || $bookingFeeKobo <= 0;
        $quote['required_publish_kobo'] = ($waiveFee || $bookingFeeKobo <= 0) ? 0 : $bookingFeeKobo;

        return $quote;
    }

    /**
     * Hold booking fee only at publish. Service payment is collected at job completion.
     */
    public function holdBookingFeeAtPublish(Job $job, User $customer, string $idempotencyKey): JobPayment
    {
        if ((int) $job->customer_id !== (int) $customer->id) {
            abort(403);
        }

        $offeredPriceNgn = (float) $job->offered_price;
        $isRecurringVisit = $job->recurring_plan_id !== null;
        $quote = $this->fees->quoteFromServiceAmountNgn($offeredPriceNgn, $isRecurringVisit);
        $bookingFeeKobo = (int) $quote['booking_fee_kobo'];
        $serviceKobo = (int) $quote['service_amount_kobo'];
        $wallet = $this->wallets->forUser($customer);
        $promoWaive = $this->feesPromo->isActive() && ! $isRecurringVisit;
        $waiveFee = $promoWaive || (! $isRecurringVisit && $this->promotions->hasFreeBookingFee($customer));

        return DB::transaction(function () use ($job, $customer, $quote, $wallet, $bookingFeeKobo, $serviceKobo, $idempotencyKey, $offeredPriceNgn, $waiveFee, $promoWaive, $isRecurringVisit): JobPayment {
            $existing = JobPayment::query()->where('job_id', $job->id)->lockForUpdate()->first();
            if ($existing && in_array($existing->escrow_status, [JobEscrowStatus::DepositHeld, JobEscrowStatus::Captured], true)) {
                return $existing;
            }

            $feeWaived = false;
            $bookingHoldKobo = 0;

            if ($waiveFee && $bookingFeeKobo > 0) {
                if (! $promoWaive && ! $isRecurringVisit) {
                    $this->promotions->consumeFreeBookingFee($customer);
                }
                $feeWaived = true;
            } elseif ($bookingFeeKobo > 0) {
                $this->ensureWalletCanFundEscrowHold($wallet, $bookingFeeKobo);

                $bookingHoldKobo = $bookingFeeKobo;
            } elseif ($promoWaive || $waiveFee) {
                $feeWaived = true;
            }

            $totalHoldKobo = $bookingHoldKobo;

            if ($totalHoldKobo > 0 && $bookingHoldKobo > 0) {
                $this->ledger->moveToEscrow(
                    wallet: $wallet,
                    amountKobo: $bookingHoldKobo,
                    type: WalletTransactionType::EscrowHold,
                    reference: null,
                    idempotencyKey: $idempotencyKey.':booking_fee',
                    metadata: ['job_id' => $job->id, 'job_uuid' => $job->uuid, 'phase' => 'publish', 'hold_type' => 'booking_fee', 'payment_protection' => true, 'label' => 'Booking fee — payment protection'],
                );
            }

            $jobPayment = $existing ?? new JobPayment(['job_id' => $job->id]);
            $jobPayment->fill([
                'customer_wallet_id' => $wallet->id,
                'payment_method' => null,
                'escrow_status' => JobEscrowStatus::DepositHeld,
                'service_amount_kobo' => $serviceKobo,
                'booking_fee_kobo' => $bookingFeeKobo,
                'booking_fee_waived' => $feeWaived,
                'deposit_kobo' => 0,
                'booking_fee_percent' => $quote['booking_fee_percent'],
                'deposit_percent' => $quote['deposit_percent'],
                'platform_fee_percent' => $quote['platform_fee_percent'],
                'fee_config_version' => $quote['fee_config_version'],
                'held_at' => now(),
                'deposit_held_kobo' => $totalHoldKobo,
            ]);
            $jobPayment->save();

            if ($bookingHoldKobo > 0) {
                EscrowHold::query()->create([
                    'job_id' => $job->id,
                    'job_payment_id' => $jobPayment->id,
                    'wallet_id' => $wallet->id,
                    'hold_type' => EscrowHoldType::BookingFee,
                    'amount_kobo' => $bookingHoldKobo,
                    'status' => 'active',
                    'release_at' => null,
                ]);
            }

            return $jobPayment->fresh();
        });
    }

    /**
     * Lock booking fee to the handshake agreed price. Does not collect service payment.
     */
    public function reconcileBookingFeeAtHandshake(
        Job $job,
        User $customer,
        float $agreedPriceNgn,
        string $idempotencyKey,
    ): JobPayment {
        if ((int) $job->customer_id !== (int) $customer->id) {
            abort(403);
        }

        $jobPayment = JobPayment::query()->where('job_id', $job->id)->first();
        if (! $jobPayment) {
            throw ValidationException::withMessages([
                'payment' => ['No booking fee hold found. Publish the booking first.'],
            ]);
        }

        $isRecurringVisit = $job->recurring_plan_id !== null;
        $quote = $this->fees->quoteFromServiceAmountNgn($agreedPriceNgn, $isRecurringVisit);
        $promoWaive = $this->feesPromo->isActive() && ! $isRecurringVisit;
        $targetBookingFeeKobo = ($jobPayment->booking_fee_waived || $promoWaive) ? 0 : (int) $quote['booking_fee_kobo'];

        return DB::transaction(function () use ($job, $customer, $quote, $jobPayment, $targetBookingFeeKobo, $agreedPriceNgn, $idempotencyKey, $promoWaive): JobPayment {
            $locked = JobPayment::query()->whereKey($jobPayment->id)->lockForUpdate()->firstOrFail();
            $wallet = $this->wallets->forUser($customer);

            $currentBookingFeeHeld = $this->sumActiveHolds($job->id, EscrowHoldType::BookingFee);
            $delta = $targetBookingFeeKobo - $currentBookingFeeHeld;

            if ($delta > 0) {
                $this->ensureWalletCanFundEscrowHold($wallet, $delta);

                $this->ledger->moveToEscrow(
                    wallet: $wallet,
                    amountKobo: $delta,
                    type: WalletTransactionType::EscrowHold,
                    reference: $locked,
                    idempotencyKey: $idempotencyKey.':fee_delta',
                    metadata: ['job_id' => $job->id, 'job_uuid' => $job->uuid, 'phase' => 'handshake', 'delta' => $delta],
                );

                EscrowHold::query()->create([
                    'job_id' => $job->id,
                    'job_payment_id' => $locked->id,
                    'wallet_id' => $wallet->id,
                    'hold_type' => EscrowHoldType::BookingFee,
                    'amount_kobo' => $delta,
                    'status' => 'active',
                    'release_at' => null,
                ]);
            } elseif ($delta < 0) {
                $refund = abs($delta);
                $this->ledger->refundEscrowToAvailable(
                    wallet: $wallet,
                    amountKobo: $refund,
                    type: WalletTransactionType::Refund,
                    reference: $locked,
                    idempotencyKey: $idempotencyKey.':fee_refund',
                    metadata: ['job_id' => $job->id, 'job_uuid' => $job->uuid, 'phase' => 'handshake', 'refund' => $refund],
                );

                $this->reduceActiveHolds($job->id, EscrowHoldType::BookingFee, $refund);
            }

            $locked->fill([
                'service_amount_kobo' => (int) $quote['service_amount_kobo'],
                'booking_fee_kobo' => $targetBookingFeeKobo,
                'booking_fee_waived' => $locked->booking_fee_waived || $promoWaive,
                'booking_fee_percent' => $quote['booking_fee_percent'],
                'deposit_percent' => $quote['deposit_percent'],
                'platform_fee_percent' => $quote['platform_fee_percent'],
                'fee_config_version' => $quote['fee_config_version'],
                'deposit_held_kobo' => $this->sumActiveHolds($job->id),
            ]);
            $locked->save();

            return $locked->fresh();
        });
    }

    public function holdAtHandshake(
        Job $job,
        User $customer,
        JobPaymentMethod $method,
        float $agreedPriceNgn,
        string $idempotencyKey,
    ): JobPayment {
        return $this->reconcileBookingFeeAtHandshake($job, $customer, $agreedPriceNgn, $idempotencyKey);
    }

    public function captureAtCompletion(
        Job $job,
        User $customer,
        float $finalPriceNgn,
        JobPaymentMethod $method,
        string $idempotencyKey,
    ): array {
        if ((int) $job->customer_id !== (int) $customer->id) {
            abort(403);
        }

        $jobPayment = JobPayment::query()->where('job_id', $job->id)->first();
        if (! $jobPayment || $jobPayment->escrow_status !== JobEscrowStatus::DepositHeld) {
            throw ValidationException::withMessages([
                'payment' => ['No active payment protection hold for this job.'],
            ]);
        }

        $agreedPriceNgn = $this->resolveAgreedPriceNgn($job, $jobPayment);
        if ($finalPriceNgn < $agreedPriceNgn) {
            throw ValidationException::withMessages([
                'final_price_ngn' => ['Final price cannot be below the agreed price of ₦'.number_format($agreedPriceNgn, 0).'.'],
            ]);
        }

        if ($method === JobPaymentMethod::Cash && $job->artisan_id) {
            $profile = ArtisanProfile::query()->where('user_id', $job->artisan_id)->first();
            if ($profile && $this->cashLimit->unsettledCount($profile) >= $this->cashLimit->maxUnsettledJobs()) {
                throw new CashLimitBlockedException($this->cashLimit->status($profile, includeJobs: false));
            }
        }

        return DB::transaction(function () use ($job, $customer, $finalPriceNgn, $idempotencyKey, $jobPayment, $method, $agreedPriceNgn): array {
            $isRecurringVisit = $job->recurring_plan_id !== null;
            $finalQuote = $this->fees->quoteFromServiceAmountNgn($finalPriceNgn, $isRecurringVisit);
            $finalServiceKobo = (int) $finalQuote['service_amount_kobo'];
            $lockedBookingFeeKobo = $jobPayment->booking_fee_waived ? 0 : (int) $jobPayment->booking_fee_kobo;
            $depositPercent = (float) config('payments.escrow_deposit_percent', 0);
            $depositKobo = 0;
            $servicePaymentKobo = 0;
            if ($method === JobPaymentMethod::Wallet) {
                if ($depositPercent > 0) {
                    $depositKobo = (int) $finalQuote['deposit_kobo'];
                } else {
                    $servicePaymentKobo = $finalServiceKobo;
                }
            }
            $targetHold = $lockedBookingFeeKobo + $depositKobo + $servicePaymentKobo;
            $alreadyHeld = (int) $jobPayment->deposit_held_kobo;
            $wallet = $this->wallets->forUser($customer);

            if ($targetHold > $alreadyHeld) {
                $delta = $targetHold - $alreadyHeld;
                if ($wallet->available_kobo < $delta) {
                    $feeNgn = Money::koboToNgn($delta);

                    throw ValidationException::withMessages([
                        'wallet' => ["Insufficient wallet balance. Add at least ₦{$feeNgn} to complete payment."],
                    ]);
                }

                $this->ledger->moveToEscrow(
                    wallet: $wallet,
                    amountKobo: $delta,
                    type: WalletTransactionType::PaymentCapture,
                    reference: $jobPayment,
                    idempotencyKey: $idempotencyKey.':capture_delta',
                    metadata: ['job_id' => $job->id, 'job_uuid' => $job->uuid, 'delta' => $delta, 'method' => $method->value],
                );

                if ($depositKobo > 0) {
                    $existingDepositHeld = $this->sumActiveHolds($job->id, EscrowHoldType::Deposit);
                    $depositDelta = max(0, $depositKobo - $existingDepositHeld);
                    if ($depositDelta > 0) {
                        $autoReleaseHours = (int) config('payments.escrow_auto_release_hours', 72);
                        EscrowHold::query()->create([
                            'job_id' => $job->id,
                            'job_payment_id' => $jobPayment->id,
                            'wallet_id' => $wallet->id,
                            'hold_type' => EscrowHoldType::Deposit,
                            'amount_kobo' => $depositDelta,
                            'status' => 'active',
                            'release_at' => now()->addHours($autoReleaseHours),
                        ]);
                    }
                }

                if ($servicePaymentKobo > 0) {
                    $existingServiceHeld = $this->sumActiveHolds($job->id, EscrowHoldType::Service);
                    $serviceDelta = max(0, $servicePaymentKobo - $existingServiceHeld);
                    if ($serviceDelta > 0) {
                        EscrowHold::query()->create([
                            'job_id' => $job->id,
                            'job_payment_id' => $jobPayment->id,
                            'wallet_id' => $wallet->id,
                            'hold_type' => EscrowHoldType::Service,
                            'amount_kobo' => $serviceDelta,
                            'status' => 'active',
                            'release_at' => null,
                        ]);
                    }
                }
            } elseif ($targetHold < $alreadyHeld) {
                $refund = $alreadyHeld - $targetHold;
                $this->ledger->refundEscrowToAvailable(
                    wallet: $wallet,
                    amountKobo: $refund,
                    type: WalletTransactionType::Refund,
                    reference: $jobPayment,
                    idempotencyKey: $idempotencyKey.':refund_delta',
                    metadata: ['job_id' => $job->id, 'job_uuid' => $job->uuid, 'refund' => $refund],
                );
                $this->reduceActiveHolds($job->id, null, $refund);
            }

            $jobPayment->fill([
                'payment_method' => $method,
                'service_amount_kobo' => $finalServiceKobo,
                'booking_fee_kobo' => $lockedBookingFeeKobo,
                'deposit_kobo' => $depositKobo,
                'captured_kobo' => $targetHold,
                'platform_fee_kobo' => (int) $finalQuote['platform_fee_kobo'],
                'escrow_status' => JobEscrowStatus::Captured,
                'captured_at' => now(),
                'deposit_held_kobo' => $targetHold,
            ]);
            $jobPayment->save();

            $receiptQuote = array_merge($finalQuote, [
                'booking_fee_kobo' => $lockedBookingFeeKobo,
                'booking_fee_ngn' => Money::koboToNgn($lockedBookingFeeKobo),
            ]);
            $receipt = $this->createReceipt($job, $jobPayment, $receiptQuote);

            $customer = User::query()->find($job->customer_id);
            if ($customer) {
                PersistInboxThenPushNotifier::send(
                    $customer,
                    new PaymentCapturedNotification($job, (int) $jobPayment->deposit_held_kobo),
                );
            }

            return [
                'job_payment' => $jobPayment,
                'receipt' => $receipt,
            ];
        });
    }

    public function releaseOnJobComplete(Job $job): void
    {
        $jobPayment = JobPayment::query()->where('job_id', $job->id)->first();
        if (! $jobPayment) {
            return;
        }

        if (! in_array($jobPayment->escrow_status, [JobEscrowStatus::Captured, JobEscrowStatus::DepositHeld], true)) {
            return;
        }

        DB::transaction(function () use ($job, $jobPayment): void {
            $wallet = $jobPayment->customerWallet;
            if (! $wallet) {
                return;
            }

            $held = (int) $jobPayment->deposit_held_kobo;
            if ($held > 0) {
                $this->ledger->releaseFromEscrow(
                    wallet: $wallet,
                    amountKobo: $held,
                    type: WalletTransactionType::EscrowRelease,
                    reference: $jobPayment,
                    idempotencyKey: 'release:job:'.$job->id,
                    metadata: ['job_id' => $job->id, 'job_uuid' => $job->uuid],
                );
            }

            EscrowHold::query()
                ->where('job_id', $job->id)
                ->where('status', 'active')
                ->update(['status' => 'released', 'released_at' => now()]);

            $jobPayment->escrow_status = JobEscrowStatus::Released;
            $jobPayment->released_at = now();
            $jobPayment->save();

            $customer = User::query()->find($job->customer_id);
            if ($customer && $held > 0) {
                PersistInboxThenPushNotifier::send(
                    $customer,
                    new EscrowReleasedNotification($job, $held),
                );
            }
        });
    }

    public function freezeForDispute(Job $job): void
    {
        $jobPayment = JobPayment::query()->where('job_id', $job->id)->first();
        if (! $jobPayment) {
            return;
        }

        $jobPayment->escrow_status = JobEscrowStatus::Disputed;
        $jobPayment->save();

        EscrowHold::query()
            ->where('job_id', $job->id)
            ->where('status', 'active')
            ->update(['status' => 'frozen']);
    }

    public function releaseFromDispute(JobDispute $dispute, string $decision = 'release_artisan'): void
    {
        $job = $dispute->job;
        if (! $job) {
            return;
        }

        if ($decision === 'release_artisan') {
            $this->releaseOnJobComplete($job);
        }
    }

    private function ensureWalletCanFundEscrowHold($wallet, int $amountKobo): void
    {
        if ($amountKobo <= 0) {
            return;
        }

        $wallet = $wallet->fresh() ?? $wallet;
        $spendable = (int) $wallet->available_kobo + (int) $wallet->escrow_kobo;
        if ($spendable < $amountKobo) {
            $feeNgn = Money::koboToNgn($amountKobo);

            throw ValidationException::withMessages([
                'wallet' => ["Insufficient wallet balance. Add at least ₦{$feeNgn} to continue."],
            ]);
        }

        $shortfall = $amountKobo - (int) $wallet->available_kobo;
        if ($shortfall > 0 && (int) $wallet->escrow_kobo >= $shortfall) {
            $this->ledger->refundEscrowToAvailable(
                wallet: $wallet,
                amountKobo: $shortfall,
                type: WalletTransactionType::EscrowRelease,
                reference: null,
                idempotencyKey: 'escrow:reallocate:'.hash('sha256', $wallet->id.':'.$amountKobo.':'.now()->timestamp),
                metadata: ['reason' => 'publish_funding', 'amount_kobo' => $shortfall],
            );
            $wallet = $wallet->fresh() ?? $wallet;
        }

        if ((int) $wallet->available_kobo < $amountKobo) {
            $feeNgn = Money::koboToNgn($amountKobo);

            throw ValidationException::withMessages([
                'wallet' => ["Insufficient wallet balance. Add at least ₦{$feeNgn} to continue."],
            ]);
        }
    }

    private function sumActiveHolds(int $jobId, ?EscrowHoldType $type = null): int
    {
        $query = EscrowHold::query()
            ->where('job_id', $jobId)
            ->where('status', 'active');

        if ($type !== null) {
            $query->where('hold_type', $type);
        }

        return (int) $query->sum('amount_kobo');
    }

    private function reduceActiveHolds(int $jobId, ?EscrowHoldType $type, int $amountKobo): void
    {
        $remaining = $amountKobo;
        $query = EscrowHold::query()
            ->where('job_id', $jobId)
            ->where('status', 'active')
            ->orderByDesc('id');

        if ($type !== null) {
            $query->where('hold_type', $type);
        }

        foreach ($query->get() as $hold) {
            if ($remaining <= 0) {
                break;
            }
            $reduce = min($remaining, (int) $hold->amount_kobo);
            $newAmount = (int) $hold->amount_kobo - $reduce;
            if ($newAmount <= 0) {
                $hold->update(['status' => 'released', 'released_at' => now(), 'amount_kobo' => 0]);
            } else {
                $hold->update(['amount_kobo' => $newAmount]);
            }
            $remaining -= $reduce;
        }
    }

    private function resolveAgreedPriceNgn(Job $job, JobPayment $jobPayment): float
    {
        if ($job->agreed_price !== null && (float) $job->agreed_price > 0) {
            return (float) $job->agreed_price;
        }

        return Money::koboToNgn((int) $jobPayment->service_amount_kobo);
    }

    private function resolveServiceAmountNgn(Job $job): float
    {
        foreach (['agreed_price', 'offered_price', 'suggested_price'] as $field) {
            $val = $job->{$field};
            if ($val !== null && (float) $val > 0) {
                return (float) $val;
            }
        }

        return 0.0;
    }

    private function createReceipt(Job $job, JobPayment $jobPayment, array $quote): PaymentReceipt
    {
        $bookingFeeKobo = (int) ($quote['booking_fee_kobo'] ?? 0);

        return PaymentReceipt::query()->create([
            'receipt_number' => 'RCP-'.Str::upper(Str::random(10)),
            'job_id' => $job->id,
            'wallet_id' => $jobPayment->customer_wallet_id,
            'line_items' => [
                ['label' => 'Service amount', 'amount_kobo' => $quote['service_amount_kobo']],
                ['label' => 'Booking fee', 'amount_kobo' => $bookingFeeKobo],
            ],
            'total_kobo' => (int) $quote['service_amount_kobo'] + $bookingFeeKobo,
            'payment_method' => $jobPayment->payment_method?->value,
        ]);
    }
}
