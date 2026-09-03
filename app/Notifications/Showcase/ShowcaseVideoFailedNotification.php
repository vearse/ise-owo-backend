<?php

declare(strict_types=1);

namespace App\Notifications\Showcase;

use App\Models\ShowcaseVideo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class ShowcaseVideoFailedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ShowcaseVideo $showcase,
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
            'kind' => 'showcase_video_failed',
            'title' => 'Showcase upload failed',
            'body' => 'We could not process your showcase video. Please try uploading again.',
            'deep_link' => '/(artisan)/showcase/create',
            'showcase_uuid' => $this->showcase->uuid,
        ];
    }
}
