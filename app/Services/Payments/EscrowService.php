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
    ) {}

    public function quoteForJob(Job $job, ?float $serviceAmountNgn = null): array
    {
        $amount = $serviceAmountNgn ?? $this->resolveServiceAmountNgn($job);

        return $this->fees->quoteFromServiceAmountNgn($amount);
    }

    /**
     * Hold booking fee (2.5%) when a draft is published, based on offered_price.
     */
    public function holdBookingFeeAtPublish(Job $job, User $customer, string $idempotencyKey): JobPayment
    {
        if ((int) $job->customer_id !== (int) $customer->id) {
            abort(403);
        }

        $offeredPriceNgn = (float) $job->offered_price;
        $quote = $this->fees->quoteFromServiceAmountNgn($offeredPriceNgn);
        $bookingFeeKobo = (int) $quote['booking_fee_kobo'];
        $wallet = $this->wallets->forUser($customer);
        $waiveFee = $this->promotions->hasFreeBookingFee($customer);

        return DB::transaction(function () use ($job, $customer, $quote, $wallet, $bookingFeeKobo, $idempotencyKey, $offeredPriceNgn, $waiveFee): JobPayment {
            $existing = JobPayment::query()->where('job_id', $job->id)->lockForUpdate()->first();
            if ($existing && in_array($existing->escrow_status, [JobEscrowStatus::DepositHeld, JobEscrowStatus::Captured], true)) {
                return $existing;
            }

            $holdKobo = 0;
            $feeWaived = false;

            if ($waiveFee && $bookingFeeKobo > 0) {
                $this->promotions->consumeFreeBookingFee($customer);
                $feeWaived = true;
            } elseif ($bookingFeeKobo > 0) {
                if ($wallet->available_kobo < $bookingFeeKobo) {
                    $feeNgn = Money::koboToNgn($bookingFeeKobo);

                    throw ValidationException::withMessages([
                        'wallet' => ["Insufficient wallet balance. Add at least ₦{$feeNgn} to publish this booking."],
                    ]);
                }

                $this->ledger->moveToEscrow(
                    wallet: $wallet,
                    amountKobo: $bookingFeeKobo,
                    type: WalletTransactionType::EscrowHold,
                    reference: null,
                    idempotencyKey: $idempotencyKey,
                    metadata: ['job_id' => $job->id, 'job_uuid' => $job->uuid, 'phase' => 'publish'],
                );
                $holdKobo = $bookingFeeKobo;
            }

            $jobPayment = $existing ?? new JobPayment(['job_id' => $job->id]);
            $jobPayment->fill([
                'customer_wallet_id' => $wallet->id,
                'payment_method' => null,
                'escrow_status' => JobEscrowStatus::DepositHeld,
                'service_amount_kobo' => Money::ngnToKobo($offeredPriceNgn),
                'booking_fee_kobo' => $bookingFeeKobo,
                'booking_fee_waived' => $feeWaived,
                'deposit_kobo' => 0,
                'booking_fee_percent' => $quote['booking_fee_percent'],
                'deposit_percent' => $quote['deposit_percent'],
                'platform_fee_percent' => $quote['platform_fee_percent'],
                'fee_config_version' => $quote['fee_config_version'],
                'held_at' => now(),
                'deposit_held_kobo' => $holdKobo,
            ]);
            $jobPayment->save();

            if ($holdKobo > 0) {
                EscrowHold::query()->create([
                    'job_id' => $job->id,
                    'job_payment_id' => $jobPayment->id,
                    'wallet_id' => $wallet->id,
                    'hold_type' => EscrowHoldType::BookingFee,
                    'amount_kobo' => $holdKobo,
                    'status' => 'active',
                    'release_at' => null,
                ]);
            }

            return $jobPayment->fresh();
        });
    }

    /**
     * Reconcile booking-fee delta when agreed price differs from publish-time offered price.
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

        $quote = $this->fees->quoteFromServiceAmountNgn($agreedPriceNgn);
        $targetBookingFeeKobo = (int) $quote['booking_fee_kobo'];
        $heldBookingFeeKobo = (int) $jobPayment->deposit_held_kobo;

        return DB::transaction(function () use ($job, $customer, $quote, $jobPayment, $targetBookingFeeKobo, $heldBookingFeeKobo, $agreedPriceNgn, $idempotencyKey): JobPayment {
            $locked = JobPayment::query()->whereKey($jobPayment->id)->lockForUpdate()->firstOrFail();
            $wallet = $this->wallets->forUser($customer);

            $delta = $targetBookingFeeKobo - $heldBookingFeeKobo;

            if ($delta > 0) {
                if ($wallet->available_kobo < $delta) {
                    $feeNgn = Money::koboToNgn($delta);

                    throw ValidationException::withMessages([
                        'wallet' => ["Insufficient wallet balance. Add at least ₦{$feeNgn} to confirm this price."],
                    ]);
                }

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

                $this->reduceActiveBookingFeeHolds($job->id, $refund);
            }

            $locked->fill([
                'service_amount_kobo' => (int) $quote['service_amount_kobo'],
                'booking_fee_kobo' => $targetBookingFeeKobo,
                'deposit_held_kobo' => $targetBookingFeeKobo,
                'booking_fee_percent' => $quote['booking_fee_percent'],
                'deposit_percent' => $quote['deposit_percent'],
                'platform_fee_percent' => $quote['platform_fee_percent'],
                'fee_config_version' => $quote['fee_config_version'],
            ]);
            $locked->save();

            return $locked->fresh();
        });
    }

    /**
     * @deprecated Use reconcileBookingFeeAtHandshake — kept for route compatibility.
     */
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

        return DB::transaction(function () use ($job, $customer, $finalPriceNgn, $idempotencyKey, $jobPayment, $method): array {
            $quote = $this->fees->quoteFromServiceAmountNgn($finalPriceNgn);
            $finalServiceKobo = (int) $quote['service_amount_kobo'];
            $bookingFeeKobo = (int) $quote['booking_fee_kobo'];
            $chargeableBookingFeeKobo = $jobPayment->booking_fee_waived ? 0 : $bookingFeeKobo;
            $depositKobo = $method === JobPaymentMethod::Wallet ? (int) $quote['deposit_kobo'] : 0;
            $targetHold = $chargeableBookingFeeKobo + $depositKobo;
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
                $jobPayment->deposit_held_kobo = $targetHold;

                if ($depositKobo > 0) {
                    $autoReleaseHours = (int) config('payments.escrow_auto_release_hours', 72);
                    EscrowHold::query()->create([
                        'job_id' => $job->id,
                        'job_payment_id' => $jobPayment->id,
                        'wallet_id' => $wallet->id,
                        'hold_type' => EscrowHoldType::Deposit,
                        'amount_kobo' => $depositKobo,
                        'status' => 'active',
                        'release_at' => now()->addHours($autoReleaseHours),
                    ]);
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
                $jobPayment->deposit_held_kobo = $targetHold;
                $this->reduceActiveBookingFeeHolds($job->id, $refund);
            }

            $jobPayment->fill([
                'payment_method' => $method,
                'service_amount_kobo' => $finalServiceKobo,
                'booking_fee_kobo' => $chargeableBookingFeeKobo,
                'deposit_kobo' => $depositKobo,
                'captured_kobo' => $targetHold,
                'platform_fee_kobo' => (int) $quote['platform_fee_kobo'],
                'escrow_status' => JobEscrowStatus::Captured,
                'captured_at' => now(),
            ]);
            $jobPayment->save();

            $receipt = $this->createReceipt($job, $jobPayment, $quote);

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

    private function reduceActiveBookingFeeHolds(int $jobId, int $amountKobo): void
    {
        $remaining = $amountKobo;
        $holds = EscrowHold::query()
            ->where('job_id', $jobId)
            ->where('hold_type', EscrowHoldType::BookingFee)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->get();

        foreach ($holds as $hold) {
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
        return PaymentReceipt::query()->create([
            'receipt_number' => 'RCP-'.Str::upper(Str::random(10)),
            'job_id' => $job->id,
            'wallet_id' => $jobPayment->customer_wallet_id,
            'line_items' => [
                ['label' => 'Service amount', 'amount_kobo' => $quote['service_amount_kobo']],
                ['label' => 'Booking fee', 'amount_kobo' => $quote['booking_fee_kobo']],
            ],
            'total_kobo' => (int) $quote['service_amount_kobo'] + (int) $quote['booking_fee_kobo'],
            'payment_method' => $jobPayment->payment_method?->value,
        ]);
    }
}
