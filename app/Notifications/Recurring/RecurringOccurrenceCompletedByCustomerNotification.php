<?php

namespace App\Notifications\Recurring;

use App\Models\RecurringOccurrence;
use App\Models\RecurringPlan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class RecurringOccurrenceCompletedByCustomerNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public RecurringOccurrence $occurrence,
        public RecurringPlan $plan,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'expo'];
    }

    public function toDatabase(object $notifiable): array
    {
        return $this->payload();
    }

    public function toExpo(object $notifiable): array
    {
        $p = $this->payload();

        return ['title' => $p['title'], 'body' => $p['body'], 'data' => $p];
    }

    private function payload(): array
    {
        return [
            'kind' => 'recurring_occurrence_completed',
            'title' => 'Visit confirmed',
            'body' => 'The customer confirmed completion of a recurring visit.',
            'recurring_plan_uuid' => $this->plan->uuid,
            'occurrence_id' => $this->occurrence->id,
            'deep_link' => '/(artisan)/recurring-plan/'.$this->plan->uuid,
        ];
    }
}
