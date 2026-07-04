<?php

namespace App\Notifications\Recurring;

use App\Models\RecurringOccurrence;
use App\Models\RecurringPlan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class RecurringOccurrenceNotSatisfiedNotification extends Notification implements ShouldQueue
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
        $label = $this->occurrence->scheduled_for?->format('M j') ?? 'a visit';

        return [
            'kind' => 'recurring_occurrence_not_satisfied',
            'title' => 'Visit not confirmed',
            'body' => "The customer reported issues with the recurring visit on {$label}.",
            'recurring_plan_uuid' => $this->plan->uuid,
            'occurrence_id' => $this->occurrence->id,
            'deep_link' => '/(artisan)/recurring-plan/'.$this->plan->uuid,
        ];
    }
}
