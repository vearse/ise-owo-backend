<?php

declare(strict_types=1);

namespace App\Notifications\Showcase;

use App\Models\ShowcaseVideo;
use App\Services\Showcase\ShowcaseSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class ShowcaseVideoReadyNotification extends Notification implements ShouldQueue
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
        $hours = ShowcaseSettings::lifetimeHours();

        return [
            'kind' => 'showcase_video_ready',
            'title' => 'Showcase is live',
            'body' => "Your showcase video is ready and visible for {$hours} hours.",
            'deep_link' => '/(artisan)/showcase',
            'showcase_uuid' => $this->showcase->uuid,
        ];
    }
}
