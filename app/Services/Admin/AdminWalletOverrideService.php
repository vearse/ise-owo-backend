<?php

namespace App\Services\Admin;

use App\Enums\WalletTransactionType;
use App\Models\Admin;
use App\Models\Job;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Payments\PaymentAuditLogger;
use App\Services\Payments\RefundExecutor;
use App\Services\Payments\RefundRuleEngine;
use App\Services\Payments\CancellationContextBuilder;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminWalletOverrideService
{
    public function __construct(
        private WalletProvisioner $wallets,
        private WalletLedgerService $ledger,
        private PaymentAuditLogger $audit,
        private CancellationContextBuilder $contextBuilder,
        private RefundRuleEngine $ruleEngine,
        private RefundExecutor $refundExecutor,
    ) {}

    public function adjustBalance(Admin $admin, User $user, int $deltaKobo, string $reason): Wallet
    {
        return DB::transaction(function () use ($admin, $user, $deltaKobo, $reason): Wallet {
            $wallet = $this->wallets->forUser($user);
            $key = 'admin:adjust:'.Str::uuid();

            if ($deltaKobo > 0) {
                $this->ledger->creditAvailable(
                    wallet: $wallet,
                    amountKobo: $deltaKobo,
                    type: WalletTransactionType::PlatformCredit,
                    idempotencyKey: $key,
                    metadata: ['admin_id' => $admin->id, 'reason' => $reason],
                );
            } elseif ($deltaKobo < 0) {
                $this->ledger->debitAvailable(
                    wallet: $wallet,
                    amountKobo: abs($deltaKobo),
                    type: WalletTransactionType::Withdrawal,
                    idempotencyKey: $key,
                    metadata: ['admin_id' => $admin->id, 'reason' => $reason],
                );
            }

            $this->audit->log('admin.wallet_adjusted', $wallet, $admin->id, [
                'delta_kobo' => $deltaKobo,
                'reason' => $reason,
            ]);

            return $wallet->fresh();
        });
    }

    public function manualRefund(Admin $admin, Job $job, string $reason): array
    {
        $ctx = $this->contextBuilder->build($job, \App\Enums\CancellationParty::Admin);
        $quote = $this->ruleEngine->evaluate($ctx);
        $quote = new \App\Data\Payments\RefundQuote(
            ruleApplied: $quote->ruleApplied,
            explanation: 'Admin manual refund: '.$reason,
            customerRefundKobo: $ctx->heldKobo,
            bookingFeeForfeitedKobo: 0,
            artisanCompensationKobo: 0,
            platformCreditKobo: 0,
            strikeDelta: 0,
        );

        $result = $this->refundExecutor->execute($job, $quote, 'admin:'.Str::uuid());

        $this->audit->log('admin.manual_refund', $result['refund_record'], $admin->id, [
            'job_id' => $job->id,
            'reason' => $reason,
        ]);

        return $result;
    }
}
