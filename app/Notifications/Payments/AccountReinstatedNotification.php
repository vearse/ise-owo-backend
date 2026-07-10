<?php

namespace App\Notifications\Payments;

use App\Models\ArtisanProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class AccountReinstatedNotification extends Notification implements ShouldQueue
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
        return [
            'kind' => 'account_reinstated',
            'title' => 'Account reinstated',
            'body' => 'Your artisan account is active again. You can accept new jobs.',
            'deep_link' => '/(artisan)/(tabs)/portfolio',
        ];
    }
}
