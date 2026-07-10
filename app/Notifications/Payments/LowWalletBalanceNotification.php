<?php

namespace App\Notifications\Payments;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class LowWalletBalanceNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $balanceKobo) {}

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
        $ngn = number_format($this->balanceKobo / 100, 0);

        return [
            'kind' => 'low_wallet_balance',
            'title' => 'Low wallet balance',
            'body' => "Your wallet balance is ₦{$ngn}. Add funds to avoid payment delays.",
            'balance_kobo' => $this->balanceKobo,
            'deep_link' => '/(user)/wallet',
        ];
    }
}
