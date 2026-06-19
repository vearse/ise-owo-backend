<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Models\User;
use App\Notifications\Chat\ChatMessageReceivedNotification;
use App\Notifications\ExpoOnlyQueuedNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notification;

/**
 * Writes Laravel database (inbox) notifications before queueing push, so the app notification list is reliable
 * even when Expo fails or jobs run out of order ({@see Notification} with {@see \Illuminate\Contracts\Queue\ShouldQueue}
 * otherwise dispatches one queue job per channel in undefined order).
 */
final class PersistInboxThenPushNotifier
{
    public static function send(User $user, Notification $notification): void
    {
        if ($notification instanceof ChatMessageReceivedNotification) {
            self::sendChatMessage($user, $notification);

            return;
        }

        self::sendDatabaseThenExpo($user, $notification);
    }

    public static function sendChatMessage(User $user, ChatMessageReceivedNotification $notification): void
    {
        $channels = $notification->via($user);
        $payload = $notification->toDatabase($user);
        $conversationUuid = (string) ($payload['conversation_uuid'] ?? '');

        if ($conversationUuid !== '' && in_array('database', $channels, true)) {
            $existing = self::findUnreadChatInboxRow($user, $conversationUuid);

            if ($existing instanceof DatabaseNotification) {
                $existing->forceFill([
                    'data' => $payload,
                    'created_at' => now(),
                ])->save();
            } else {
                $user->notifyNow($notification, ['database']);
            }
        } elseif (in_array('database', $channels, true)) {
            $user->notifyNow($notification, ['database']);
        }

        if (in_array('expo', $channels, true)) {
            $user->notify(new ExpoOnlyQueuedNotification($notification));
        }
    }

    private static function sendDatabaseThenExpo(User $user, Notification $notification): void
    {
        $channels = $notification->via($user);

        if (in_array('database', $channels, true) && method_exists($notification, 'toDatabase')) {
            $user->notifyNow($notification, ['database']);
        }

        if (in_array('expo', $channels, true) && method_exists($notification, 'toExpo')) {
            $user->notify(new ExpoOnlyQueuedNotification($notification));
        }
    }

    private static function findUnreadChatInboxRow(User $user, string $conversationUuid): ?DatabaseNotification
    {
        return $user->unreadNotifications()
            ->where('type', ChatMessageReceivedNotification::class)
            ->orderByDesc('created_at')
            ->get()
            ->first(function (DatabaseNotification $row) use ($conversationUuid): bool {
                $data = $row->data;

                return is_array($data)
                    && ($data['kind'] ?? '') === 'chat_message_received'
                    && ($data['conversation_uuid'] ?? '') === $conversationUuid;
            });
    }
}
