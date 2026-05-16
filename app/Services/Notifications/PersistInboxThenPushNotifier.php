<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Models\User;
use App\Notifications\ExpoOnlyQueuedNotification;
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
        $channels = $notification->via($user);

        if (in_array('database', $channels, true) && method_exists($notification, 'toDatabase')) {
            $user->notifyNow($notification, ['database']);
        }

        if (in_array('expo', $channels, true) && method_exists($notification, 'toExpo')) {
            $user->notify(new ExpoOnlyQueuedNotification($notification));
        }
    }
}
