<?php

namespace App\Notifications\Payments;

use App\Models\ArtisanProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class AccountSuspendedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ArtisanProfile $profile) {}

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
        $until = $this->profile->suspended_until?->format('M j, g:i A') ?? 'review';

        return [
            'kind' => 'account_suspended',
            'title' => 'Account suspended',
            'body' => sprintf('Your artisan account is suspended until %s.', $until),
            'suspended_until' => $this->profile->suspended_until?->toIso8601String(),
            'deep_link' => '/(artisan)/strikes',
        ];
    }
}
