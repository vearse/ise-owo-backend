<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

/**
 * Queues only the Expo channel for a wrapped notification, used after the inbox row is written via {@see PersistInboxThenPushNotifier}.
 */
final class ExpoOnlyQueuedNotification extends Notification implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public Notification $inner,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['expo'];
    }

    /**
     * @return array{title?: string, body?: string, data?: array<string, mixed>, sound?: string}
     */
    public function toExpo(object $notifiable): array
    {
        if (! method_exists($this->inner, 'toExpo')) {
            return [];
        }

        /** @var array{title?: string, body?: string, data?: array<string, mixed>, sound?: string} */
        return $this->inner->toExpo($notifiable);
    }
}
