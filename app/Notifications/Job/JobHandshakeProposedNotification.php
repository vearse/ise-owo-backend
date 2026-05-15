<?php

namespace App\Notifications\Job;

use App\Models\Job;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class JobHandshakeProposedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Job $job,
        public string $proposedPrice,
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
        $this->job->loadMissing('customer');
        $name = $this->job->customer?->name ?? 'The customer';

        return [
            'kind' => 'job_handshake_proposed',
            'title' => 'Price change request',
            'body' => "{$name} proposed a new price of ₦{$this->proposedPrice}. Review it in the app.",
            'job_uuid' => $this->job->uuid,
            'deep_link' => '/(artisan)/(tabs)/jobs',
            'proposed_price' => $this->proposedPrice,
        ];
    }
}
