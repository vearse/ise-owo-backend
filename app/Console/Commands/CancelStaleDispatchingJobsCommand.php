<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Admin\AdminJobCancellationService;
use Illuminate\Console\Command;

class CancelStaleDispatchingJobsCommand extends Command
{
    protected $signature = 'jobs:cancel-stale-dispatching';

    protected $description = 'Cancel published jobs stuck in dispatching longer than JOB_STALE_DISPATCH_CANCEL_HOURS (default 72)';

    public function handle(AdminJobCancellationService $cancellations): int
    {
        $hours = (int) config('jobs.stale_dispatch_cancel_hours', 24);
        $result = $cancellations->cancelStaleDispatchingJobs();

        $this->info(sprintf(
            'Scanned %d stale dispatching job(s); cancelled %d (threshold: %d hour(s)).',
            $result['scanned'],
            $result['cancelled'],
            $hours,
        ));

        return self::SUCCESS;
    }
}
