<?php

declare(strict_types=1);

namespace App\Notifications\Auth;

use App\Support\Auth\DeviceContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class NewDeviceLoginNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private DeviceContext $device,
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
        $label = $this->device->deviceName ?? ucfirst($this->device->normalizedPlatform()).' device';

        return [
            'kind' => 'new_device_login',
            'title' => 'New sign-in to your account',
            'body' => "A sign-in was detected from {$label}. If this wasn't you, remove the device in Settings and change your password.",
            'device_name' => $this->device->deviceName,
            'platform' => $this->device->normalizedPlatform(),
            'deep_link' => '/tools/trusted-devices',
        ];
    }
}
