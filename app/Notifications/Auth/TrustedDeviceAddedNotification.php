<?php

declare(strict_types=1);

namespace App\Notifications\Auth;

use App\Models\TrustedDevice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class TrustedDeviceAddedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private TrustedDevice $device,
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

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $label = $this->device->device_name ?? ucfirst($this->device->platform).' device';

        return [
            'kind' => 'trusted_device_added',
            'title' => 'New trusted device',
            'body' => "{$label} was added to your trusted devices. You can remove it anytime in Settings.",
            'device_name' => $this->device->device_name,
            'platform' => $this->device->platform,
            'deep_link' => '/tools/trusted-devices',
        ];
    }
}
