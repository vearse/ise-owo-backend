<?php

namespace App\Notifications\Channels;

use App\Services\Notifications\ExpoPushClient;
use Illuminate\Notifications\Notification;

class ExpoPushChannel
{
    public function __construct(
        private ExpoPushClient $client,
    ) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toExpo')) {
            return;
        }

        /** @var array{title?: string, body?: string, data?: array<string, mixed>}|null $payload */
        $payload = $notification->toExpo($notifiable);
        if (! is_array($payload) || $payload === []) {
            return;
        }

        $tokens = $notifiable->relationLoaded('pushTokens')
            ? $notifiable->pushTokens
            : $notifiable->pushTokens()->get();

        $messages = [];
        foreach ($tokens as $row) {
            $token = $row->token ?? null;
            if (! is_string($token) || $token === '') {
                continue;
            }
            $messages[] = array_filter([
                'to' => $token,
                'title' => $payload['title'] ?? null,
                'body' => $payload['body'] ?? null,
                'data' => $payload['data'] ?? null,
                'sound' => $payload['sound'] ?? 'default',
                'channelId' => $payload['channelId'] ?? 'default',
                'priority' => $payload['priority'] ?? 'high',
            ], fn ($v) => $v !== null);
        }

        if ($messages === []) {
            return;
        }

        $this->client->sendMessages($messages);
    }
}
