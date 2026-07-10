<?php

namespace App\Notifications\Payments;

use App\Models\Job;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class EscrowReleasedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Job $job,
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
        return [
            'kind' => 'escrow_released',
            'title' => 'Payment Protection released',
            'body' => 'Funds were released after job completion.',
            'job_uuid' => $this->job->uuid,
            'amount_kobo' => $this->amountKobo,
            'deep_link' => '/(user)/wallet/payment/'.$this->job->uuid,
        ];
    }
}
