<?php

namespace App\Services\Payments;

use App\Data\Payments\RefundQuote;
use App\Enums\JobEscrowStatus;
use App\Enums\RefundRecordStatus;
use App\Enums\StrikeReasonCode;
use App\Enums\WalletTransactionType;
use App\Models\EscrowHold;
use App\Models\Job;
use App\Models\JobPayment;
use App\Models\RefundRecord;
use App\Models\User;
use App\Notifications\Payments\RefundProcessedNotification;
use App\Services\Artisan\StrikeService;
use App\Services\Notifications\PersistInboxThenPushNotifier;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use Illuminate\Support\Facades\DB;

class RefundExecutor
{
    public function __construct(
        private WalletProvisioner $wallets,
        private WalletLedgerService $ledger,
        private StrikeService $strikes,
        private PaymentAuditLogger $audit,
    ) {}

    /**
     * @return array{refund_record: RefundRecord, quote: RefundQuote}
     */
    public function execute(Job $job, RefundQuote $quote, string $cancelEventId, ?User $actor = null): array
    {
        $idempotencyBase = 'refund:'.$job->uuid.':'.$cancelEventId;

        return DB::transaction(function () use ($job, $quote, $idempotencyBase, $actor): array {
            $existing = RefundRecord::query()
                ->where('job_id', $job->id)
                ->where('rule_applied', $quote->ruleApplied->value)
                ->where('status', RefundRecordStatus::Completed)
                ->first();

            if ($existing) {
                return ['refund_record' => $existing, 'quote' => $quote];
            }

            $record = RefundRecord::query()->create([
                'job_id' => $job->id,
                'party' => 'cancel',
                'rule_applied' => $quote->ruleApplied->value,
                'amounts' => $quote->toArray(),
                'status' => RefundRecordStatus::Processing,
            ]);

            $txIds = [];
            $payment = JobPayment::query()->where('job_id', $job->id)->lockForUpdate()->first();

            if ($payment && $quote->customerRefundKobo > 0) {
                $wallet = $payment->customerWallet ?? $this->wallets->forUser($job->customer);
                $tx = $this->ledger->refundEscrowToAvailable(
                    wallet: $wallet,
                    amountKobo: $quote->customerRefundKobo,
                    type: WalletTransactionType::Refund,
                    reference: $record,
                    idempotencyKey: $idempotencyBase.':customer',
                    metadata: ['job_uuid' => $job->uuid, 'rule' => $quote->ruleApplied->value],
                );
                $txIds[] = $tx->id;
            }

            if ($quote->platformCreditKobo > 0 && $job->customer) {
                $wallet = $this->wallets->forUser($job->customer);
                $tx = $this->ledger->creditAvailable(
                    wallet: $wallet,
                    amountKobo: $quote->platformCreditKobo,
                    type: WalletTransactionType::PlatformCredit,
                    reference: $record,
                    idempotencyKey: $idempotencyBase.':platform_credit',
                    metadata: ['job_uuid' => $job->uuid, 'rule' => $quote->ruleApplied->value],
                );
                $txIds[] = $tx->id;
            }

            if ($quote->artisanCompensationKobo > 0 && $job->artisan_id) {
                $artisan = User::query()->find($job->artisan_id);
                if ($artisan) {
                    $wallet = $this->wallets->forUser($artisan);
                    $tx = $this->ledger->creditAvailable(
                        wallet: $wallet,
                        amountKobo: $quote->artisanCompensationKobo,
                        type: WalletTransactionType::EarningCredit,
                        reference: $record,
                        idempotencyKey: $idempotencyBase.':artisan_comp',
                        metadata: ['job_uuid' => $job->uuid, 'rule' => $quote->ruleApplied->value],
                    );
                    $txIds[] = $tx->id;
                }
            }

            if ($payment) {
                EscrowHold::query()
                    ->where('job_id', $job->id)
                    ->where('status', 'active')
                    ->update(['status' => 'released', 'released_at' => now()]);

                $payment->escrow_status = JobEscrowStatus::Refunded;
                $payment->released_at = now();
                $payment->save();
            }

            $record->update([
                'status' => RefundRecordStatus::Completed,
                'wallet_transaction_ids' => $txIds,
                'completed_at' => now(),
            ]);

            if ($quote->strikeDelta > 0 && $job->artisan_id) {
                $profile = $job->artisan?->artisanProfile;
                if ($profile) {
                    $reason = match ($quote->ruleApplied->value) {
                        'artisan_no_show' => StrikeReasonCode::ArtisanNoShow,
                        default => StrikeReasonCode::ArtisanCancel,
                    };
                    $this->strikes->addStrike(
                        profile: $profile,
                        reasonCode: $reason->value,
                        description: $quote->explanation,
                        job: $job,
                    );
                }
            }

            $this->audit->log(
                action: 'refund.processed',
                subject: $record,
                actorId: $actor?->id,
                payload: ['job_id' => $job->id, 'rule' => $quote->ruleApplied->value],
            );

            if ($job->customer && $quote->customerRefundKobo > 0) {
                DB::afterCommit(function () use ($job, $quote, $record): void {
                    PersistInboxThenPushNotifier::send(
                        $job->customer,
                        new RefundProcessedNotification($job, $quote, $record),
                    );
                });
            }

            return ['refund_record' => $record->fresh(), 'quote' => $quote];
        });
    }
}
