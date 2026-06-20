<?php

namespace App\Notifications\Recurring;

use App\Models\RecurringPlan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class RecurringPlanOfferNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public RecurringPlan $plan,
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
     * @return array{title: string, body: string, data: array<string, mixed>}
     */
    public function toExpo(object $notifiable): array
    {
        $p = $this->payload();

        return [
            'title' => $p['title'],
            'body' => $p['body'],
            'data' => $p,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $this->plan->loadMissing(['service', 'customer']);

        return [
            'kind' => 'recurring_plan_offer',
            'title' => 'Recurring booking offer',
            'body' => 'A customer wants you on a recurring schedule. Review and respond.',
            'recurring_plan_uuid' => $this->plan->uuid,
            'deep_link' => '/(artisan)/(tabs)/jobs',
        ];
    }
}
