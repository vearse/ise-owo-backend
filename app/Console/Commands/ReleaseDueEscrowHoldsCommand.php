<?php

namespace App\Console\Commands;

use App\Models\EscrowHold;
use App\Models\Job;
use App\Services\Payments\EscrowService;
use Illuminate\Console\Command;

class ReleaseDueEscrowHoldsCommand extends Command
{
    protected $signature = 'escrow:release-due';

    protected $description = 'Auto-release escrow holds past their release window';

    public function handle(EscrowService $escrow): int
    {
        $holds = EscrowHold::query()
            ->where('status', 'active')
            ->whereNotNull('release_at')
            ->where('release_at', '<=', now())
            ->get();

        foreach ($holds as $hold) {
            $job = Job::query()->find($hold->job_id);
            if ($job) {
                $escrow->releaseOnJobComplete($job);
            }
        }

        $this->info('Processed '.$holds->count().' due escrow holds.');

        return self::SUCCESS;
    }
}
