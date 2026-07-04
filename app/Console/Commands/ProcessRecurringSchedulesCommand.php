<?php

namespace App\Console\Commands;

use App\Services\Recurring\RecurringScheduleProcessor;
use Illuminate\Console\Command;

class ProcessRecurringSchedulesCommand extends Command
{
    protected $signature = 'recurring:process-daily';

    protected $description = 'Create recurring occurrences, send nudges, and auto-confirm or skip overdue cycles';

    public function handle(RecurringScheduleProcessor $processor): int
    {
        $processor->run();

        $this->info('Recurring schedule processed.');

        return self::SUCCESS;
    }
}
