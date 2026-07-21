<?php

namespace App\Notifications\Payments;

use App\Models\PayoutRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class PayoutCompletedNotification extends Notification implements ShouldQueue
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
        $ngn = number_format($this->payout->net_kobo / 100, 0);

        return [
            'kind' => 'payout_completed',
            'title' => 'Payout sent',
            'body' => "₦{$ngn} has been sent to your bank account.",
            'payout_uuid' => $this->payout->uuid,
            'deep_link' => '/(artisan)/wallet/payout/'.$this->payout->uuid,
        ];
    }
}
