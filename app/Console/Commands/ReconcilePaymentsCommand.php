<?php

namespace App\Console\Commands;

use App\Models\PaymentGatewayTransaction;
use App\Services\Payments\TopUpService;
use Illuminate\Console\Command;

class ReconcilePaymentsCommand extends Command
{
    protected $signature = 'payments:reconcile';

    protected $description = 'Reconcile Paystack transactions against local gateway records';

    public function handle(TopUpService $topUp): int
    {
        $lookbackHours = (int) config('payments.reconciliation_lookback_hours', 48);
        $since = now()->subHours($lookbackHours);

        $pending = PaymentGatewayTransaction::query()
            ->where('status', 'pending')
            ->where('created_at', '>=', $since)
            ->get();

        $recovered = 0;

        foreach ($pending as $tx) {
            if ($topUp->reconcilePending($tx)) {
                $recovered++;
            }
        }

        $this->info("Recovered {$recovered} orphaned payment(s).");

        return self::SUCCESS;
    }
}
