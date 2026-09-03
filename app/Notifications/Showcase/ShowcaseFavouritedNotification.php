<?php

declare(strict_types=1);

namespace App\Notifications\Showcase;

use App\Models\ArtisanProfile;
use App\Models\ShowcaseVideo;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class ShowcaseFavouritedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ArtisanProfile $artisanProfile,
        public User $customer,
        public ?ShowcaseVideo $showcase = null,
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
            'kind' => 'showcase_favourited',
            'title' => 'New favourite',
            'body' => sprintf('%s favourited your profile.', $this->customer->name ?? 'A customer'),
            'deep_link' => '/(artisan)/showcase',
            'showcase_uuid' => $this->showcase?->uuid,
            'customer_user_id' => $this->customer->id,
        ];
    }
}
