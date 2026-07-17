<?php

namespace App\Notifications\Payments;

use App\Models\RecurringBillingPeriod;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RecurringBillingPaidNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public RecurringBillingPeriod $period) {}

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

        return (new MailMessage)
            ->subject('Recurring payment reserved')
            ->line("We've reserved ₦{$amount} from your wallet for your upcoming recurring visits.")
            ->line('Your visits will be confirmed automatically once the billing period starts.')
            ->action('View recurring plans', url('/'));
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
        $amount = number_format((float) $this->period->total_amount, 2);

        return [
            'kind' => 'recurring_billing_paid',
            'title' => 'Recurring payment reserved',
            'body' => "₦{$amount} was reserved from your wallet for upcoming visits.",
            'period_id' => $this->period->id,
            'deep_link' => '/(user)/recurring-bookings',
        ];
    }
}
