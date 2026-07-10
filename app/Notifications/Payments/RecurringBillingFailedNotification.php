<?php

namespace App\Notifications\Payments;

use App\Models\RecurringBillingPeriod;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class RecurringBillingFailedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public RecurringBillingPeriod $period) {}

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
            'kind' => 'recurring_billing_failed',
            'title' => 'Recurring payment failed',
            'body' => 'We could not charge your wallet for the recurring billing period. Please top up and retry.',
            'period_id' => $this->period->id,
            'deep_link' => '/(user)/wallet',
        ];
    }
}
