<?php

namespace App\Services\Payments;

use App\Enums\JobEscrowStatus;
use App\Enums\WalletTransactionType;
use App\Models\Admin;
use App\Models\DisputeResolution;
use App\Models\Job;
use App\Models\JobDispute;
use App\Models\JobPayment;
use App\Models\User;
use App\Notifications\Payments\DisputeResolvedNotification;
use App\Services\Artisan\ArtisanEarningRecorderService;
use App\Services\Notifications\PersistInboxThenPushNotifier;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use Illuminate\Support\Facades\DB;

class DisputeResolutionService
{
    public function __construct(
        private WalletProvisioner $wallets,
        private WalletLedgerService $ledger,
        private EscrowService $escrow,
        private ArtisanEarningRecorderService $earnings,
        private PaymentAuditLogger $audit,
    ) {}

    /**
     * @return array{resolution: DisputeResolution, tx_ids: list<int>}
     */
    public function resolve(
        JobDispute $dispute,
        Admin $admin,
        string $outcome,
        int $customerPercent = 0,
        int $artisanPercent = 0,
        bool $applyDisputeFee = false,
    ): array {
        $job = $dispute->job;
        if (! $job) {
            throw new \InvalidArgumentException('Dispute has no job.');
        }

        $payment = JobPayment::query()->where('job_id', $job->id)->first();
        $heldKobo = $payment ? (int) $payment->deposit_held_kobo : 0;
        $disputeFee = $applyDisputeFee ? (int) config('cancellation_refunds.dispute_fee_kobo', 0) : 0;

        return DB::transaction(function () use ($dispute, $admin, $outcome, $customerPercent, $artisanPercent, $job, $payment, $heldKobo, $disputeFee): array {
            $txIds = [];
            $idempotencyBase = 'dispute:'.$dispute->uuid;

            if ($outcome === 'full_refund_customer' && $heldKobo > 0 && $payment) {
                $wallet = $payment->customerWallet ?? $this->wallets->forUser($job->customer);
                $tx = $this->ledger->refundEscrowToAvailable(
                    wallet: $wallet,
                    amountKobo: $heldKobo,
                    type: WalletTransactionType::Refund,
                    reference: $dispute,
                    idempotencyKey: $idempotencyBase.':full_refund',
                    metadata: ['job_uuid' => $job->uuid],
                );
                $txIds[] = $tx->id;
                $payment->escrow_status = JobEscrowStatus::Refunded;
                $payment->save();
            } elseif ($outcome === 'release_to_artisan') {
                $this->escrow->releaseFromDispute($dispute, 'release_artisan');
                if ($job->status->value === 'completed' || $job->status->value === 'in_progress') {
                    $this->earnings->recordForCompletedJob($job);
                }
            } elseif ($outcome === 'split' && $heldKobo > 0 && $payment) {
                $customerKobo = (int) round($heldKobo * $customerPercent / 100);
                $artisanKobo = (int) round($heldKobo * $artisanPercent / 100);

                if ($customerKobo > 0) {
                    $wallet = $payment->customerWallet ?? $this->wallets->forUser($job->customer);
                    $tx = $this->ledger->refundEscrowToAvailable(
                        wallet: $wallet,
                        amountKobo: $customerKobo,
                        type: WalletTransactionType::Refund,
                        reference: $dispute,
                        idempotencyKey: $idempotencyBase.':split_customer',
                        metadata: ['job_uuid' => $job->uuid, 'percent' => $customerPercent],
                    );
                    $txIds[] = $tx->id;
                }

                if ($artisanKobo > 0 && $job->artisan_id) {
                    $artisan = User::query()->find($job->artisan_id);
                    if ($artisan) {
                        $wallet = $this->wallets->forUser($artisan);
                        $tx = $this->ledger->creditAvailable(
                            wallet: $wallet,
                            amountKobo: $artisanKobo,
                            type: WalletTransactionType::EarningCredit,
                            reference: $dispute,
                            idempotencyKey: $idempotencyBase.':split_artisan',
                            metadata: ['job_uuid' => $job->uuid, 'percent' => $artisanPercent],
                        );
                        $txIds[] = $tx->id;
                    }
                }

                $payment->escrow_status = JobEscrowStatus::Released;
                $payment->released_at = now();
                $payment->save();
            } elseif ($outcome === 'no_action' && $payment) {
                $payment->escrow_status = JobEscrowStatus::DepositHeld;
                $payment->save();
            }

            $resolution = DisputeResolution::query()->create([
                'job_dispute_id' => $dispute->id,
                'outcome' => $outcome,
                'customer_percent' => $customerPercent,
                'artisan_percent' => $artisanPercent,
                'dispute_fee_kobo' => $disputeFee,
                'wallet_transaction_ids' => $txIds,
                'resolved_by_admin_id' => $admin->id,
            ]);

            $this->audit->log('dispute.resolved', $resolution, $admin->id, [
                'outcome' => $outcome,
                'job_id' => $job->id,
            ]);

            $summary = sprintf('Dispute resolved: %s.', str_replace('_', ' ', $outcome));
            DB::afterCommit(function () use ($job, $dispute, $summary): void {
                if ($job->customer) {
                    PersistInboxThenPushNotifier::send($job->customer, new DisputeResolvedNotification($job, $dispute, $summary));
                }
                if ($job->artisan) {
                    PersistInboxThenPushNotifier::send($job->artisan, new DisputeResolvedNotification($job, $dispute, $summary));
                }
            });

            return ['resolution' => $resolution, 'tx_ids' => $txIds];
        });
    }
}
