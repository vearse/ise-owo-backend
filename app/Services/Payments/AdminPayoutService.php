<?php

namespace App\Services\Payments;

use App\Enums\PayoutRequestStatus;
use App\Enums\WalletTransactionType;
use App\Models\PayoutRequest;
use App\Models\User;
use App\Notifications\Payments\PayoutCompletedNotification;
use App\Notifications\Payments\PayoutFailedNotification;
use App\Services\Notifications\PersistInboxThenPushNotifier;
use App\Services\Wallet\WalletLedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminPayoutService
{
    public function __construct(
        private WalletLedgerService $ledger,
        private PaymentAuditLogger $audit,
    ) {}

    public function approveAndComplete(PayoutRequest $payout, User $admin): PayoutRequest
    {
        if (! in_array($payout->status, [PayoutRequestStatus::Queued, PayoutRequestStatus::Processing], true)) {
            throw ValidationException::withMessages(['payout' => ['Payout is not in a completable state.']]);
        }

        if ($payout->scheduled_for && $payout->scheduled_for->isFuture()) {
            throw ValidationException::withMessages(['payout' => ['Standard payout is not yet due.']]);
        }

        $payout->update([
            'status' => PayoutRequestStatus::Completed,
            'admin_actor_id' => $admin->id,
            'processed_at' => now(),
        ]);

        $this->audit->log('payout.completed', $payout, $admin->id);

        $user = $payout->artisanProfile?->user;
        if ($user) {
            PersistInboxThenPushNotifier::send($user, new PayoutCompletedNotification($payout));
        }

        return $payout->fresh();
    }

    public function markFailed(PayoutRequest $payout, User $admin, string $reason): PayoutRequest
    {
        if (! in_array($payout->status, [PayoutRequestStatus::Queued, PayoutRequestStatus::Processing], true)) {
            throw ValidationException::withMessages(['payout' => ['Payout cannot be marked failed.']]);
        }

        return DB::transaction(function () use ($payout, $admin, $reason): PayoutRequest {
            $wallet = $payout->wallet;
            if ($wallet) {
                $this->ledger->creditAvailable(
                    wallet: $wallet,
                    amountKobo: $payout->amount_kobo,
                    type: WalletTransactionType::PayoutReversal,
                    reference: $payout,
                    idempotencyKey: 'payout:reversal:'.$payout->uuid,
                    metadata: ['reason' => $reason],
                );
            }

            $payout->update([
                'status' => PayoutRequestStatus::Failed,
                'failure_reason' => $reason,
                'admin_actor_id' => $admin->id,
                'processed_at' => now(),
            ]);

            $this->audit->log('payout.failed', $payout, $admin->id, ['reason' => $reason]);

            $user = $payout->artisanProfile?->user;
            if ($user) {
                PersistInboxThenPushNotifier::send($user, new PayoutFailedNotification($payout));
            }

            return $payout->fresh();
        });
    }

    public function markProcessing(PayoutRequest $payout, User $admin): PayoutRequest
    {
        if ($payout->status !== PayoutRequestStatus::Queued) {
            throw ValidationException::withMessages(['payout' => ['Only queued payouts can be marked processing.']]);
        }

        $payout->update([
            'status' => PayoutRequestStatus::Processing,
            'admin_actor_id' => $admin->id,
        ]);

        $this->audit->log('payout.processing', $payout, $admin->id);

        return $payout->fresh();
    }
}
