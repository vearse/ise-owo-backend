<?php

declare(strict_types=1);

namespace App\Notifications\Showcase;

use App\Enums\ShowcaseReactionType;
use App\Models\ShowcaseVideo;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class ShowcaseReactionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ShowcaseVideo $showcase,
        public ?User $reactor,
        public ShowcaseReactionType $type,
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
        $emoji = $this->type === ShowcaseReactionType::Fire ? '🔥' : '👍';
        $name = $this->reactor?->name ?? 'Someone';

        return [
            'kind' => 'showcase_reaction',
            'title' => 'Showcase reaction',
            'body' => sprintf('%s reacted %s to your showcase.', $name, $emoji),
            'deep_link' => '/(artisan)/showcase',
            'showcase_uuid' => $this->showcase->uuid,
            'reaction_type' => $this->type->value,
        ];
    }
}
