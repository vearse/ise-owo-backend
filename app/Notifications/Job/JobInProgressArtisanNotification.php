<?php

namespace App\Notifications\Job;

use App\Models\Job;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** Artisan receives when the customer marks work as started or reschedule moves job to in progress. */
class JobInProgressArtisanNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  'customer_ack'|'reschedule'  $context
     */
    public function __construct(
        public Job $job,
        public string $context,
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

        $body = match ($this->context) {
            'reschedule' => "{$name} rescheduled this booking; it is now marked as in progress.",
            default => "{$name} confirmed that work has started on this booking.",
        };

        return [
            'kind' => $this->context === 'reschedule' ? 'job_in_progress_reschedule' : 'job_in_progress_customer_ack',
            'title' => 'Work in progress',
            'body' => $body,
            'job_uuid' => $this->job->uuid,
            'deep_link' => '/(artisan)/(tabs)/jobs',
            'context' => $this->context,
        ];
    }
}
