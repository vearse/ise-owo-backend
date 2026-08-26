<?php

declare(strict_types=1);

namespace App\Notifications\Job;

use App\Models\Job;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class JobCompletedByAdminNotification extends Notification implements ShouldQueue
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
        return [
            'kind' => 'job_completed_admin',
            'title' => 'Job completed',
            'body' => 'The platform marked this job as complete.',
            'job_uuid' => $this->job->uuid,
            'deep_link' => '/(user)/(tabs)/book-service',
        ];
    }
}
