<?php

namespace App\Jobs;

use App\Models\RecurringOccurrence;
use App\Models\UserSetting;
use App\Notifications\RecurringOccurrenceNudgeNotification;
use App\Services\Notifications\NotificationTopicGate;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class SendRecurringOccurrenceNudgeJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $occurrenceId,
    ) {}

    public function handle(NotificationTopicGate $gate): void
    {
        DB::transaction(function () use ($gate): void {
            $occurrence = RecurringOccurrence::query()
                ->with(['plan.customer', 'plan.service'])
                ->lockForUpdate()
                ->find($this->occurrenceId);

            if ($occurrence === null) {
                return;
            }

            $customer = $occurrence->plan?->customer;
            if ($customer === null) {
                return;
            }

            $gate->notify(
                $customer,
                UserSetting::NOTIFICATION_JOB_LIFECYCLE,
                new RecurringOccurrenceNudgeNotification($occurrence)
            );

            // TODO: WhatsApp nudge when transactional WA channel is available.
        });
    }
}
