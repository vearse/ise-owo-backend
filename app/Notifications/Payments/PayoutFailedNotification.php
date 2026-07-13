<?php

namespace App\Notifications\Payments;

use App\Models\PayoutRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class PayoutFailedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public PayoutRequest $payout) {}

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
        $reason = $this->payout->failure_reason ?? 'Please try again or contact support.';

        return [
            'kind' => 'payout_failed',
            'title' => 'Payout failed',
            'body' => $reason,
            'payout_uuid' => $this->payout->uuid,
            'failure_reason' => $this->payout->failure_reason,
            'deep_link' => '/(artisan)/wallet/payout/'.$this->payout->uuid,
        ];
    }
}
