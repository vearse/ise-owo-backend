<?php

namespace App\Notifications\Payments;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowWalletBalanceNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $balanceKobo,
        public ?int $requiredKobo = null,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database', 'expo'];
        if ($notifiable->email && $notifiable->email_verified_at) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $balance = number_format($this->balanceKobo / 100, 2);
        $mail = (new MailMessage)
            ->subject('Low wallet balance')
            ->line("Your Ise Owo wallet balance is ₦{$balance}.");

        if ($this->requiredKobo !== null && $this->requiredKobo > $this->balanceKobo) {
            $required = number_format($this->requiredKobo / 100, 2);
            $mail->line("You need at least ₦{$required} for an upcoming recurring payment. Please add funds to avoid missed visits.");
        } else {
            $mail->line('Add funds to avoid payment delays on bookings and recurring plans.');
        }

        return $mail->action('Open wallet', url('/'));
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
        $ngn = number_format($this->balanceKobo / 100, 2);
        $body = $this->requiredKobo !== null && $this->requiredKobo > $this->balanceKobo
            ? "Your wallet balance is ₦{$ngn}. Add funds before your recurring payment is due."
            : "Your wallet balance is ₦{$ngn}. Add funds to avoid payment delays.";

        return [
            'kind' => 'low_wallet_balance',
            'title' => 'Low wallet balance',
            'body' => $body,
            'balance_kobo' => $this->balanceKobo,
            'required_kobo' => $this->requiredKobo,
            'deep_link' => '/(user)/wallet',
        ];
    }
}
