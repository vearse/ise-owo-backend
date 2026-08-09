<?php

declare(strict_types=1);

namespace App\Notifications\Guarantor;

use App\Models\ArtisanProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class GuarantorRollupVerifiedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ArtisanProfile $profile) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'expo'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return $this->payload();
    }

    /** @return array{title: string, body: string, data: array<string, mixed>} */
    public function toExpo(object $notifiable): array
    {
        $payload = $this->payload();

        return ['title' => $payload['title'], 'body' => $payload['body'], 'data' => $payload];
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        return [
            'kind' => 'guarantor_rollup_verified',
            'title' => 'Reliable check unlocked',
            'body' => 'Your kin verification is complete. Customers can now see the Reliable check on your profile.',
            'deep_link' => '/(artisan)/tools/guarantors',
        ];
    }
}
