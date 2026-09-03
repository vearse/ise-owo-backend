<?php

declare(strict_types=1);

namespace App\Notifications\Showcase;

use App\Models\Job;
use App\Models\ShowcaseVideo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class ShowcaseBookingStartedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ShowcaseVideo $showcase,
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
            'kind' => 'showcase_booking_started',
            'title' => 'Booking from showcase',
            'body' => 'A customer started a booking from your showcase video.',
            'deep_link' => '/(artisan)/showcase',
            'showcase_uuid' => $this->showcase->uuid,
            'job_uuid' => $this->job->uuid,
        ];
    }
}
