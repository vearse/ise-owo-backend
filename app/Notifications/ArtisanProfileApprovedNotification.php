<?php

namespace App\Notifications;

use App\Models\ArtisanProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ArtisanProfileApprovedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ArtisanProfile $profile,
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
            'kind' => 'artisan_profile_approved',
            'audit_event' => 'artisan.approved',
            'title' => 'Account approved',
            'body' => 'Your artisan profile is approved. You can start receiving job offers.',
            'deep_link' => '/(artisan)/(tabs)/portfolio',
            'artisan_profile_id' => $this->profile->id,
            'approved_at' => $this->profile->approved_at?->toIso8601String(),
        ];
    }
}
