<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Notifications\Notification;

final class NotificationTopicGate
{
    public static function notify(User $user, string $topic, Notification $notification): void
    {
        if (! UserSetting::notificationsTopicEnabled((int) $user->id, $topic)) {
            return;
        }

        PersistInboxThenPushNotifier::send($user, $notification);
    }
}
