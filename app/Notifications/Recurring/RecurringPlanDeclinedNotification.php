<?php

namespace App\Notifications\Recurring;

use App\Models\RecurringPlan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class RecurringPlanDeclinedNotification extends Notification implements ShouldQueue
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
        return [
            'kind' => 'recurring_plan_declined',
            'title' => 'Recurring offer update',
            'body' => 'An artisan declined your recurring booking. We are finding alternatives.',
            'recurring_plan_uuid' => $this->plan->uuid,
            'deep_link' => '/(user)/recurring-bookings/'.$this->plan->uuid,
        ];
    }
}
