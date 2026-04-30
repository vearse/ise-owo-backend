<?php

namespace App\Services\Notifications;

use App\Models\User;
use App\Models\UserPushToken;
use Illuminate\Validation\ValidationException;

class PushTokenService
{
    public function register(User $user, string $token, string $platform, ?string $deviceId, ?string $appVersion): UserPushToken
    {
        if (! ExpoPushClient::isValidExpoPushToken($token)) {
            throw ValidationException::withMessages([
                'token' => ['Invalid Expo push token format.'],
            ]);
        }

        $platform = in_array($platform, ['ios', 'android', 'web'], true) ? $platform : 'unknown';

        $row = UserPushToken::query()->firstOrNew(['token' => $token]);
        $row->user_id = $user->id;
        $row->platform = $platform;
        $row->device_id = $deviceId;
        $row->app_version = $appVersion;
        $row->last_used_at = now();
        $row->save();

        return $row;
    }

    public function revokeByToken(User $user, string $token): void
    {
        UserPushToken::query()
            ->where('user_id', $user->id)
            ->where('token', $token)
            ->delete();
    }

    public function revokeOptionalTokenOnLogout(User $user, ?string $token): void
    {
        if ($token !== null && $token !== '') {
            $this->revokeByToken($user, $token);

            return;
        }

        UserPushToken::query()->where('user_id', $user->id)->delete();
    }
}
