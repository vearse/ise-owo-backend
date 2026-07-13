<?php

namespace App\Notifications\Job;

use App\Models\Job;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class JobArtisanArrivedNotification extends Notification implements ShouldQueue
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
            'sound' => 'default',
            'channelId' => 'job_lifecycle',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $this->job->loadMissing('artisan');
        $name = $this->job->artisan?->name ?? 'Your artisan';

        return [
            'kind' => 'job_artisan_arrived',
            'title' => 'Artisan arrived',
            'body' => "{$name} has arrived.",
            'job_uuid' => $this->job->uuid,
            'deep_link' => '/(user)/job/'.$this->job->uuid,
        ];
    }
}
