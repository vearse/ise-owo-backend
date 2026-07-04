<?php

namespace App\Notifications\Job;

use App\Models\Job;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class JobRedispatchedArtisanNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Job $job,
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
        $this->job->loadMissing('service');

        $service = $this->job->service?->name ?? $this->job->title ?? 'this booking';

        return [
            'kind' => 'job_redispatched',
            'title' => 'Customer found another artisan',
            'body' => "You were released from {$service}. The customer is matching with someone else.",
            'job_uuid' => $this->job->uuid,
            'deep_link' => '/(artisan)/(tabs)',
        ];
    }
}
