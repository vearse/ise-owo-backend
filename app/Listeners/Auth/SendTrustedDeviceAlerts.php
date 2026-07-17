<?php

declare(strict_types=1);

namespace App\Listeners\Auth;

use App\Events\Auth\NewDeviceLoginDetected;
use App\Events\Auth\TrustedDeviceAdded;
use App\Mail\NewDeviceLoginMail;
use App\Mail\TrustedDeviceAddedMail;
use App\Notifications\Auth\NewDeviceLoginNotification;
use App\Notifications\Auth\TrustedDeviceAddedNotification;
use App\Services\Notifications\PersistInboxThenPushNotifier;
use Illuminate\Support\Facades\Mail;

final class SendTrustedDeviceAlerts
{
    public function handleNewDeviceLogin(NewDeviceLoginDetected $event): void
    {
        $user = $event->user;
        $ctx = $event->device;
        $label = $ctx->deviceName ?? ucfirst($ctx->normalizedPlatform()).' device';
        $signedInAt = now()->timezone(config('app.timezone', 'UTC'))->format('M j, Y g:i A T');

        PersistInboxThenPushNotifier::send($user, new NewDeviceLoginNotification($ctx));

        if ($user->email && $user->email_verified_at) {
            Mail::to($user->email)->queue(new NewDeviceLoginMail(
                deviceLabel: $label,
                platform: $ctx->normalizedPlatform(),
                signedInAt: $signedInAt,
            ));
        }
    }

    public function handleTrustedDeviceAdded(TrustedDeviceAdded $event): void
    {
        $user = $event->user;
        $device = $event->device;
        $label = $device->device_name ?? ucfirst($device->platform).' device';
        $trustedAt = ($device->trusted_at ?? now())->timezone(config('app.timezone', 'UTC'))->format('M j, Y g:i A T');

        PersistInboxThenPushNotifier::send($user, new TrustedDeviceAddedNotification($device));

        if ($user->email && $user->email_verified_at) {
            Mail::to($user->email)->queue(new TrustedDeviceAddedMail(
                deviceLabel: $label,
                platform: $device->platform,
                trustedAt: $trustedAt,
            ));
        }
    }
}
