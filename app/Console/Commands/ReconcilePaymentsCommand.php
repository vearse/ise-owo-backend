<?php

namespace App\Console\Commands;

use App\Enums\WalletTransactionType;
use App\Models\PaymentGatewayTransaction;
use App\Services\Payments\FraudDetectionService;
use App\Services\Payments\Gateway\PaymentGatewayManager;
use App\Services\Payments\TopUpService;
use App\Services\Wallet\WalletLedgerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReconcilePaymentsCommand extends Command
{
    protected $signature = 'payments:reconcile';

    protected $description = 'Reconcile Paystack transactions against local gateway records';

    public function handle(
        PaymentGatewayManager $gateways,
        WalletLedgerService $ledger,
        FraudDetectionService $fraud,
    ): int {
        $lookbackHours = (int) config('payments.reconciliation_lookback_hours', 48);
        $since = now()->subHours($lookbackHours);

        $pending = PaymentGatewayTransaction::query()
            ->where('status', 'pending')
            ->where('created_at', '>=', $since)
            ->get();

        $recovered = 0;

        foreach ($pending as $tx) {
            try {
                $driver = $gateways->driver($tx->driver);
                $verified = $driver->verify($tx->reference);
                if (($verified['status'] ?? '') !== 'success') {
                    continue;
                }

                if ((int) $verified['amount_kobo'] !== (int) $tx->amount_kobo) {
                    $user = $tx->wallet?->user;
                    if ($user) {
                        $fraud->flag($user, 'amount_mismatch', (int) $tx->amount_kobo, [
                            'reference' => $tx->reference,
                            'expected_kobo' => $tx->amount_kobo,
                            'verified_kobo' => $verified['amount_kobo'] ?? null,
                        ]);
                    }
                    Log::warning('Payment reconciliation amount mismatch', ['reference' => $tx->reference]);

                    continue;
                }

                DB::transaction(function () use ($tx, $ledger): void {
                    $locked = PaymentGatewayTransaction::query()->whereKey($tx->id)->lockForUpdate()->firstOrFail();
                    if ($locked->status === 'success') {
                        return;
                    }

                    $ledger->creditAvailable(
                        wallet: $locked->wallet,
                        amountKobo: $locked->amount_kobo,
                        type: WalletTransactionType::TopUp,
                        reference: $locked,
                        idempotencyKey: 'topup:reconcile:'.$locked->reference,
                        metadata: ['reference' => $locked->reference, 'reconciled' => true],
                    );

                    $locked->update([
                        'status' => 'success',
                        'paid_at' => now(),
                    ]);
                });

                $recovered++;
            } catch (\Throwable $e) {
                Log::error('Payment reconciliation failed', [
                    'reference' => $tx->reference,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("Recovered {$recovered} orphaned payment(s).");

        return self::SUCCESS;
    }
}
