<?php

namespace App\Console\Commands;

use App\Enums\PlanStatus;
use App\Jobs\SendPlanReminderJob;
use App\Models\Plan;
use Illuminate\Console\Command;

class SendDuePlanRemindersCommand extends Command
{
    protected $signature = 'plans:send-due';
  

    protected $description = 'Dispatch jobs for plan reminders that are due';

    public function handle(): int
    {
        $now = now();

        echo $now;
        
        Plan::query()
            ->where('status', PlanStatus::Pending)
            ->where('remind_at', '<=', $now)
            ->orderBy('id')
            ->each(function (Plan $plan): void {
                dispatch(new SendPlanReminderJob($plan->id));
            });

        return self::SUCCESS;
    }
}
