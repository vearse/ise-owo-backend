<?php

namespace App\Notifications\Payments;

use App\Models\RecurringBillingPeriod;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RecurringBillingDueNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public RecurringBillingPeriod $period,
        public bool $prefunded = false,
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
        $amount = number_format((float) $this->period->total_amount, 2);
        $mail = (new MailMessage)
            ->subject('Recurring payment due tomorrow')
            ->line("Your recurring billing period starts {$this->period->period_start}.");

        if ($this->prefunded) {
            $mail->line("We have reserved approximately ₦{$amount} in payment protection for this period.")
                ->line('No further action is needed unless you want to cancel or change your plan.');
        } else {
            $mail->line("We will charge approximately ₦{$amount} from your wallet when the period begins.")
                ->line('Top up your wallet to avoid missed visits.');
        }

        return $mail->action('View recurring plans', url('/'));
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
            'kind' => 'recurring_billing_due',
            'title' => 'Recurring payment due tomorrow',
            'body' => $this->prefunded
                ? sprintf('Funds reserved for your recurring period starting %s.', $this->period->period_start)
                : sprintf('Your recurring billing period starts %s. Top up your wallet if needed.', $this->period->period_start),
            'period_id' => $this->period->id,
            'prefunded' => $this->prefunded,
            'deep_link' => '/(user)/recurring-bookings',
        ];
    }
}
