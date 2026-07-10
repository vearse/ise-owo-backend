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
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EscrowService
{
    public function __construct(
        private WalletProvisioner $wallets,
        private WalletLedgerService $ledger,
        private FeeQuoteService $fees,
    ) {}

    public function quoteForJob(Job $job, ?float $serviceAmountNgn = null): array
    {
        $amount = $serviceAmountNgn ?? $this->resolveServiceAmountNgn($job);

        return $this->fees->quoteFromServiceAmountNgn($amount);
    }

    public function holdAtHandshake(
        Job $job,
        User $customer,
        JobPaymentMethod $method,
        float $agreedPriceNgn,
        string $idempotencyKey,
    ): JobPayment {
        if ((int) $job->customer_id !== (int) $customer->id) {
            abort(403);
        }

        $quote = $this->fees->quoteFromServiceAmountNgn($agreedPriceNgn);
        $wallet = $this->wallets->forUser($customer);

        $bookingFeeKobo = (int) $quote['booking_fee_kobo'];
        $depositKobo = $method === JobPaymentMethod::Wallet ? (int) $quote['deposit_kobo'] : 0;
        $holdTotalKobo = $bookingFeeKobo + $depositKobo;

        return DB::transaction(function () use ($job, $method, $quote, $wallet, $bookingFeeKobo, $depositKobo, $holdTotalKobo, $idempotencyKey, $agreedPriceNgn): JobPayment {
            $existing = JobPayment::query()->where('job_id', $job->id)->lockForUpdate()->first();
            if ($existing && $existing->escrow_status === JobEscrowStatus::DepositHeld) {
                return $existing;
            }

            $jobPayment = $existing ?? new JobPayment(['job_id' => $job->id]);
            $jobPayment->fill([
                'customer_wallet_id' => $wallet->id,
                'payment_method' => $method,
                'escrow_status' => JobEscrowStatus::DepositHeld,
                'service_amount_kobo' => Money::ngnToKobo($agreedPriceNgn),
                'booking_fee_kobo' => $bookingFeeKobo,
                'deposit_kobo' => $depositKobo,
                'booking_fee_percent' => $quote['booking_fee_percent'],
                'deposit_percent' => $quote['deposit_percent'],
                'platform_fee_percent' => $quote['platform_fee_percent'],
                'fee_config_version' => $quote['fee_config_version'],
                'held_at' => now(),
            ]);
            $jobPayment->save();

            if ($holdTotalKobo > 0) {
                $this->ledger->moveToEscrow(
                    wallet: $wallet,
                    amountKobo: $holdTotalKobo,
                    type: WalletTransactionType::EscrowHold,
                    reference: $jobPayment,
                    idempotencyKey: $idempotencyKey.':hold',
                    metadata: ['job_id' => $job->id, 'job_uuid' => $job->uuid, 'method' => $method->value],
                );
            }

            $jobPayment->deposit_held_kobo = $holdTotalKobo;
            $jobPayment->save();

            if ($bookingFeeKobo > 0) {
                EscrowHold::query()->create([
                    'job_id' => $job->id,
                    'job_payment_id' => $jobPayment->id,
                    'wallet_id' => $wallet->id,
                    'hold_type' => EscrowHoldType::BookingFee,
                    'amount_kobo' => $bookingFeeKobo,
                    'status' => 'active',
                    'release_at' => null,
                ]);
            }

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

            return $jobPayment->fresh();
        });
    }

    public function captureAtCompletion(
        Job $job,
        User $customer,
        float $finalPriceNgn,
        string $idempotencyKey,
    ): array {
        if ((int) $job->customer_id !== (int) $customer->id) {
            abort(403);
        }

        $jobPayment = JobPayment::query()->where('job_id', $job->id)->first();
        if (! $jobPayment || $jobPayment->escrow_status !== JobEscrowStatus::DepositHeld) {
            throw ValidationException::withMessages([
                'payment' => ['No active payment protection hold for this job. Complete the price handshake first.'],
            ]);
        }

        return DB::transaction(function () use ($job, $customer, $finalPriceNgn, $idempotencyKey, $jobPayment): array {
            $quote = $this->fees->quoteFromServiceAmountNgn($finalPriceNgn);
            $finalServiceKobo = (int) $quote['service_amount_kobo'];
            $bookingFeeKobo = (int) $quote['booking_fee_kobo'];
            $depositKobo = $jobPayment->payment_method === JobPaymentMethod::Wallet
                ? (int) $quote['deposit_kobo']
                : 0;

            $alreadyHeld = (int) $jobPayment->deposit_held_kobo;
            $targetHold = $bookingFeeKobo + $depositKobo;
            $wallet = $this->wallets->forUser($customer);

            if ($targetHold > $alreadyHeld) {
                $delta = $targetHold - $alreadyHeld;
                $this->ledger->moveToEscrow(
                    wallet: $wallet,
                    amountKobo: $delta,
                    type: WalletTransactionType::PaymentCapture,
                    reference: $jobPayment,
                    idempotencyKey: $idempotencyKey.':capture_delta',
                    metadata: ['job_id' => $job->id, 'job_uuid' => $job->uuid, 'delta' => $delta],
                );
                $jobPayment->deposit_held_kobo = $targetHold;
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
            }

            $jobPayment->fill([
                'service_amount_kobo' => $finalServiceKobo,
                'booking_fee_kobo' => $bookingFeeKobo,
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
