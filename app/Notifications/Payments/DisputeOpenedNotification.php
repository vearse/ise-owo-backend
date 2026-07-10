<?php

namespace App\Notifications\Payments;

use App\Models\Job;
use App\Models\JobDispute;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class DisputeOpenedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Job $job,
        public JobDispute $dispute,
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
            'kind' => 'dispute_opened',
            'title' => 'Dispute opened',
            'body' => 'A dispute was raised on your booking.',
            'job_uuid' => $this->job->uuid,
            'dispute_uuid' => $this->dispute->uuid,
            'deep_link' => '/(user)/job/dispute/'.$this->job->uuid,
        ];
    }
}
