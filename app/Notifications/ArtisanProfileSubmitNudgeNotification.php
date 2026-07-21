<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ArtisanProfileSubmitNudgeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $sendCount,
        public int $completion,
        public bool $canSubmitForReview,
        public string $title,
        public string $body,
    ) {}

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
            'title' => is_string($p['title'] ?? null) ? $p['title'] : 'Ise Owo',
            'body' => is_string($p['body'] ?? null) ? $p['body'] : '',
            'data' => $p,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'kind' => 'artisan_profile_submit_nudge',
            'type' => 'artisan_profile_submit_nudge',
            'send_count' => $this->sendCount,
            'completion' => $this->completion,
            'can_submit_for_review' => $this->canSubmitForReview,
            'title' => $this->title,
            'body' => $this->body,
            'deep_link' => '/(artisan)/(tabs)/portfolio',
        ];
    }
}
