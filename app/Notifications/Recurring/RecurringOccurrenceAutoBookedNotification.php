<?php

namespace App\Notifications\Recurring;

use App\Models\RecurringOccurrence;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class RecurringOccurrenceAutoBookedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public RecurringOccurrence $occurrence) {}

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
        $this->occurrence->loadMissing('plan');
        $plan = $this->occurrence->plan;
        $label = $this->occurrence->scheduled_for?->format('M j') ?? 'your visit';

        return [
            'kind' => 'recurring_occurrence_auto_booked',
            'title' => 'Recurring visit booked',
            'body' => "Your visit for {$label} has been booked automatically.",
            'recurring_plan_uuid' => $plan?->uuid,
            'occurrence_id' => $this->occurrence->id,
            'deep_link' => '/(user)/recurring-bookings/'.($plan?->uuid ?? ''),
        ];
    }
}
