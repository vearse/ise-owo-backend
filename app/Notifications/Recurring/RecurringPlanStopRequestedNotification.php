<?php

namespace App\Notifications\Recurring;

use App\Models\RecurringPlan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class RecurringPlanStopRequestedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public RecurringPlan $plan) {}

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
        $this->plan->loadMissing('preferredArtisan');
        $artisanName = $this->plan->preferredArtisan?->name ?? 'Your artisan';
        $note = trim((string) $this->plan->stop_request_note);
        $body = $note !== ''
            ? "{$artisanName} asked to stop this recurring schedule. Review their note and decide whether to stop."
            : "{$artisanName} asked to stop this recurring schedule. You can stop the booking from the plan details.";

        return [
            'kind' => 'recurring_plan_stop_requested',
            'title' => 'Recurring stop requested',
            'body' => $body,
            'recurring_plan_uuid' => $this->plan->uuid,
            'stop_request_note' => $note !== '' ? $note : null,
            'deep_link' => '/(user)/recurring-bookings/'.$this->plan->uuid,
        ];
    }
}
