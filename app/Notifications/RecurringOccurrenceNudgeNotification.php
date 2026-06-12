<?php

namespace App\Notifications;

use App\Models\RecurringOccurrence;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class RecurringOccurrenceNudgeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private RecurringOccurrence $occurrence,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'expo'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return $this->payload();
    }

    /**
     * @return array<string, mixed>
     */
    public function toExpo(object $notifiable): array
    {
        return $this->payload();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $plan = $this->occurrence->plan;
        $serviceName = $plan?->service?->name ?? 'your service';
        $date = $this->occurrence->scheduled_for?->format('M j') ?? '';

        return [
            'kind' => 'recurring_occurrence_nudge',
            'title' => 'Confirm your upcoming booking',
            'body' => "Your {$serviceName} visit on {$date} needs confirmation.",
            'recurring_plan_uuid' => $plan?->uuid,
            'occurrence_id' => $this->occurrence->id,
            'deep_link' => $plan ? '/(user)/recurring-bookings/'.$plan->uuid : null,
        ];
    }
}
