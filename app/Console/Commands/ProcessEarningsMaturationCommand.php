<?php

namespace App\Console\Commands;

use App\Services\Artisan\EarningsMaturationService;
use Illuminate\Console\Command;

class ProcessEarningsMaturationCommand extends Command
{
    protected $signature = 'earnings:maturation';

    protected $description = 'Transition pending artisan earnings to available and credit wallets';

    public function handle(EarningsMaturationService $maturation): int
    {
        $count = $maturation->processDue();
        $this->info("Matured {$count} earning(s).");

        return self::SUCCESS;
    }
}
