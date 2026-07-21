<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\TrustedDevice;
use App\Models\User;
use App\Support\Auth\DeviceContext;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class TrustedDeviceService
{
    public function hashDeviceId(string $platform, string $deviceId): string
    {
        $key = (string) config('trusted_devices.hmac_key', config('app.key'));
        $payload = strtolower(trim($platform)).':'.trim($deviceId);

        return hash_hmac('sha256', $payload, $key);
    }

    public function resolveHash(DeviceContext $ctx): ?string
    {
        if (! $ctx->hasDeviceId()) {
            return null;
        }

        return $this->hashDeviceId($ctx->normalizedPlatform(), $ctx->deviceId);
    }

    public function isTrusted(User $user, ?string $deviceIdHash): bool
    {
        if ($deviceIdHash === null || $deviceIdHash === '') {
            return false;
        }

        $device = TrustedDevice::query()
            ->where('user_id', $user->id)
            ->where('device_id_hash', $deviceIdHash)
            ->where('is_active', true)
            ->first();

        if (! $device instanceof TrustedDevice) {
            return false;
        }

        $expiryDays = (int) config('trusted_devices.inactivity_expiry_days', 0);
        if ($expiryDays > 0 && $device->last_used_at !== null) {
            $cutoff = now()->subDays($expiryDays);
            if ($device->last_used_at->lt($cutoff)) {
                $this->revokeRecord($device, 'inactivity');

                return false;
            }
        }

        return true;
    }

    public function findActive(User $user, string $deviceIdHash): ?TrustedDevice
    {
        return TrustedDevice::query()
            ->where('user_id', $user->id)
            ->where('device_id_hash', $deviceIdHash)
            ->where('is_active', true)
            ->first();
    }

    public function trustDevice(User $user, DeviceContext $ctx): TrustedDevice
    {
        $hash = $this->resolveHash($ctx);
        if ($hash === null) {
            throw ValidationException::withMessages([
                'device_id' => ['A device identifier is required to trust this device.'],
            ]);
        }

        $now = now();
        $existing = TrustedDevice::query()
            ->where('user_id', $user->id)
            ->where('device_id_hash', $hash)
            ->first();

        if ($existing instanceof TrustedDevice) {
            $existing->forceFill([
                'device_name' => $ctx->deviceName ?? $existing->device_name,
                'platform' => $ctx->normalizedPlatform(),
                'app_version' => $ctx->appVersion ?? $existing->app_version,
                'trusted_at' => $existing->trusted_at ?? $now,
                'last_used_at' => $now,
                'is_active' => true,
                'revoked_at' => null,
                'revoke_reason' => null,
            ])->save();

            return $existing->fresh();
        }

        $this->enforceMaxDevices($user);

        return TrustedDevice::query()->create([
            'user_id' => $user->id,
            'device_id_hash' => $hash,
            'device_name' => $ctx->deviceName,
            'platform' => $ctx->normalizedPlatform(),
            'app_version' => $ctx->appVersion,
            'trusted_at' => $now,
            'last_used_at' => $now,
            'is_active' => true,
        ]);
    }

    public function touchDevice(User $user, DeviceContext $ctx): void
    {
        $hash = $this->resolveHash($ctx);
        if ($hash === null) {
            return;
        }

        $device = $this->findActive($user, $hash);
        if ($device instanceof TrustedDevice) {
            $device->forceFill(['last_used_at' => now()])->save();
        }
    }

    public function revokeDevice(User $user, int $trustedDeviceId): void
    {
        $device = TrustedDevice::query()
            ->where('user_id', $user->id)
            ->where('id', $trustedDeviceId)
            ->where('is_active', true)
            ->first();

        if (! $device instanceof TrustedDevice) {
            throw ValidationException::withMessages([
                'device' => ['Trusted device not found.'],
            ]);
        }

        $this->revokeRecord($device, 'user_revoke');
    }

    public function revokeAllExcept(User $user, ?string $keepDeviceIdHash): int
    {
        $query = TrustedDevice::query()
            ->where('user_id', $user->id)
            ->where('is_active', true);

        if ($keepDeviceIdHash !== null && $keepDeviceIdHash !== '') {
            $query->where('device_id_hash', '!=', $keepDeviceIdHash);
        }

        $count = 0;
        foreach ($query->get() as $device) {
            $this->revokeRecord($device, 'user_revoke_others');
            $count++;
        }

        $currentToken = $user->currentAccessToken();
        $tokenQuery = $user->tokens();
        if ($currentToken !== null) {
            $tokenQuery->where('id', '!=', $currentToken->id);
        }
        $tokenQuery->delete();

        return $count;
    }

    public function revokeAllForUser(User $user, string $reason = 'password_reset'): void
    {
        $devices = TrustedDevice::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->get();

        foreach ($devices as $device) {
            $this->revokeRecord($device, $reason);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listActiveForUser(User $user): array
    {
        return TrustedDevice::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->orderByDesc('last_used_at')
            ->get()
            ->map(fn (TrustedDevice $d): array => $this->toApiArray($d))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(TrustedDevice $device): array
    {
        return [
            'id' => $device->id,
            'device_name' => $device->device_name,
            'platform' => $device->platform,
            'app_version' => $device->app_version,
            'trusted_at' => $device->trusted_at?->toIso8601String(),
            'last_used_at' => $device->last_used_at?->toIso8601String(),
            'is_current' => false,
        ];
    }

    public function createLoginChallenge(int $userId, ?string $deviceIdHash): string
    {
        $token = (string) Str::uuid();
        $ttl = max(60, (int) config('trusted_devices.login_challenge_ttl_seconds', 300));

        Cache::put($this->loginChallengeKey($token), [
            'user_id' => $userId,
            'device_id_hash' => $deviceIdHash,
            'created_at' => now()->toIso8601String(),
        ], now()->addSeconds($ttl));

        return $token;
    }

    /**
     * @return array{user_id: int, device_id_hash: ?string}|null
     */
    public function consumeLoginChallenge(string $token): ?array
    {
        $key = $this->loginChallengeKey($token);
        $payload = Cache::get($key);
        Cache::forget($key);

        if (! is_array($payload) || ! isset($payload['user_id'])) {
            return null;
        }

        return [
            'user_id' => (int) $payload['user_id'],
            'device_id_hash' => isset($payload['device_id_hash']) && is_string($payload['device_id_hash'])
                ? $payload['device_id_hash']
                : null,
        ];
    }

    /**
     * @return array{user_id: int, device_id_hash: ?string}|null
     */
    public function peekLoginChallenge(string $token): ?array
    {
        $payload = Cache::get($this->loginChallengeKey($token));

        if (! is_array($payload) || ! isset($payload['user_id'])) {
            return null;
        }

        return [
            'user_id' => (int) $payload['user_id'],
            'device_id_hash' => isset($payload['device_id_hash']) && is_string($payload['device_id_hash'])
                ? $payload['device_id_hash']
                : null,
        ];
    }

    public function refreshLoginChallenge(string $token): void
    {
        $payload = Cache::get($this->loginChallengeKey($token));
        if (! is_array($payload)) {
            return;
        }

        $ttl = max(60, (int) config('trusted_devices.login_challenge_ttl_seconds', 300));
        Cache::put($this->loginChallengeKey($token), $payload, now()->addSeconds($ttl));
    }

    private function loginChallengeKey(string $token): string
    {
        return 'login_challenge:'.hash('sha256', $token);
    }

    private function enforceMaxDevices(User $user): void
    {
        $max = max(1, (int) config('trusted_devices.max_devices_per_user', 10));
        $activeCount = TrustedDevice::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->count();

        if ($activeCount < $max) {
            return;
        }

        $oldest = TrustedDevice::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->orderBy('last_used_at')
            ->first();

        if ($oldest instanceof TrustedDevice) {
            $this->revokeRecord($oldest, 'max_devices');
        }
    }

    private function revokeRecord(TrustedDevice $device, string $reason): void
    {
        $device->forceFill([
            'is_active' => false,
            'revoked_at' => now(),
            'revoke_reason' => $reason,
        ])->save();
    }
}
