<?php

namespace App\Notifications\Payments;

use App\Models\ArtisanProfile;
use App\Models\ArtisanStrike;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ArtisanStrikeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ArtisanStrike $strike,
        public ArtisanProfile $profile,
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
        $until = $this->profile->suspended_until?->format('M j, g:i A') ?? 'soon';

        return [
            'kind' => 'artisan_strike',
            'title' => 'Strike issued',
            'body' => sprintf(
                'Strike: %s. Suspended for %sh until %s. Active strikes: %d.',
                str_replace('_', ' ', $this->strike->reason_code),
                $this->strike->suspension_hours,
                $until,
                $this->profile->active_strike_count,
            ),
            'strike_id' => $this->strike->id,
            'suspended_until' => $this->profile->suspended_until?->toIso8601String(),
            'active_strike_count' => $this->profile->active_strike_count,
            'deep_link' => '/(artisan)/strikes',
        ];
    }
}
