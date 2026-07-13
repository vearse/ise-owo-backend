<?php

namespace App\Notifications\Payments;

use App\Models\ArtisanEarning;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class EarningCreditedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ArtisanEarning $earning,
        public int $amountKobo,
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
        $ngn = number_format($this->amountKobo / 100, 0);

        return [
            'kind' => 'earning_available',
            'title' => 'Earnings available',
            'body' => "₦{$ngn} is now available in your wallet.",
            'earning_id' => $this->earning->id,
            'amount_kobo' => $this->amountKobo,
            'deep_link' => '/(artisan)/earnings',
        ];
    }
}
