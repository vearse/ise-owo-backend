<?php

namespace App\Notifications;

use App\Models\Plan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class PlanReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Plan $plan,
    ) {}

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
     * @return array{title: string, body: string, data: array<string, mixed>}
     */
    public function toExpo(object $notifiable): array
    {
        $p = $this->payload();
        $title = is_string($p['title'] ?? null) ? $p['title'] : 'Reminder';
        $body = is_string($p['body'] ?? null) ? $p['body'] : 'You have a scheduled reminder.';

        return [
            'title' => $title,
            'body' => $body,
            'data' => $p,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $plan = $this->plan->loadMissing('remindable');

        return [
            'kind' => 'plan_reminder',
            'type' => 'plan_reminder',
            'plan_id' => $plan->id,
            'remindable_type' => $plan->remindable_type,
            'remindable_id' => $plan->remindable_id,
            'title' => $plan->title ?? 'Reminder',
            'body' => $plan->body ?? 'You have a scheduled reminder.',
            'meta' => $plan->meta,
            'remind_at' => $plan->remind_at?->toIso8601String(),
        ];
    }
}
