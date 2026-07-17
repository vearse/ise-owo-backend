<?php

namespace App\Console\Commands;

use App\Services\Payments\RecurringPaymentService;
use Illuminate\Console\Command;

class RecurringBillDueCommand extends Command
{
    protected $signature = 'recurring:bill-due';

    protected $description = 'Charge due recurring billing periods from customer wallets';

    public function handle(RecurringPaymentService $payments): int
    {
        $charged = $payments->processDuePeriods();
        $notified = $payments->notifyDuePeriods(1);

        $this->info("Charged {$charged} period(s); notified {$notified} upcoming due period(s).");

        return self::SUCCESS;
    }
}
