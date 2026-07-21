<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Support\NigerianPhoneNormalizer;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Cache;

final class OtpSendRateLimiter
{
    private const CACHE_PREFIX = 'otp_send_rl:v1:';

    public const PURPOSE_LOGIN = 'login';

    public const PURPOSE_PASSWORD_RESET = 'password_reset';

    public const PURPOSE_PIN_RESET = 'pin_reset';

    public const PURPOSE_DEVICE_LOGIN = 'device_login';

    /**
     * @throws HttpResponseException
     */
    public function validateBeforeSend(string $rawPhone, string $purpose): void
    {
        $phone = NigerianPhoneNormalizer::normalize($rawPhone);
        $key = $this->key($phone, $purpose);
        $state = $this->readState($key);

        if ($state['locked_until'] !== null && $state['locked_until'] > $this->timestamp()) {
            $until = \Carbon\Carbon::createFromTimestamp($state['locked_until']);

            throw new HttpResponseException(
                response()->unprocessableEntity(
                    'Too many code requests. Try again later.',
                    [
                        'code' => 'otp_locked',
                        'locked_until' => $until->toIso8601String(),
                    ]
                )
            );
        }

        if ($state['locked_until'] !== null && $state['locked_until'] <= $this->timestamp()) {
            $state = $this->emptyState();
        }

        $max = config('otp_sms.max_sends_per_burst', 3);
        if ($state['count'] >= $max) {
            $lockoutMins = (int) config('otp_sms.lockout_minutes', 60);
            $lockedUntil = $this->timestamp() + ($lockoutMins * 60);
            $this->writeState($key, [
                'count' => $state['count'],
                'last_sent_at' => $state['last_sent_at'],
                'locked_until' => $lockedUntil,
            ]);

            $until = \Carbon\Carbon::createFromTimestamp($lockedUntil);

            throw new HttpResponseException(
                response()->unprocessableEntity(
                    'Too many code requests. Try again in about '.$lockoutMins.' minutes.',
                    [
                        'code' => 'otp_locked',
                        'locked_until' => $until->toIso8601String(),
                    ]
                )
            );
        }

        $cooldown = (int) config('otp_sms.cooldown_seconds', 90);
        if ($state['last_sent_at'] !== null && ($this->timestamp() - $state['last_sent_at']) < $cooldown) {
            $retry = $cooldown - ($this->timestamp() - $state['last_sent_at']);

            throw new HttpResponseException(
                response()->unprocessableEntity(
                    'Please wait before requesting another code.',
                    [
                        'code' => 'otp_cooldown',
                        'retry_after_seconds' => max(1, $retry),
                    ]
                )
            );
        }
    }

    /**
     * Call after a successful SMS hand-off (or dev skip when no Termii).
     */
    public function recordSuccessfulSend(string $rawPhone, string $purpose): void
    {
        $phone = NigerianPhoneNormalizer::normalize($rawPhone);
        $key = $this->key($phone, $purpose);
        $state = $this->readState($key);

        if ($state['locked_until'] !== null && $state['locked_until'] <= $this->timestamp()) {
            $state = $this->emptyState();
        }

        $max = (int) config('otp_sms.max_sends_per_burst', 3);
        $newCount = $state['count'] + 1;
        $lockoutSecs = (int) config('otp_sms.lockout_minutes', 60) * 60;

        $lockedUntil = null;
        if ($newCount >= $max) {
            $lockedUntil = $this->timestamp() + $lockoutSecs;
        }

        $this->writeState($key, [
            'count' => $newCount,
            'last_sent_at' => $this->timestamp(),
            'locked_until' => $lockedUntil,
        ]);
    }

    public function clear(string $rawPhone, string $purpose): void
    {
        $phone = NigerianPhoneNormalizer::normalize($rawPhone);
        Cache::forget($this->key($phone, $purpose));
    }

    private function timestamp(): int
    {
        return (int) now()->timestamp;
    }

    private function key(string $normalizedPhone, string $purpose): string
    {
        return self::CACHE_PREFIX.$purpose.':'.$normalizedPhone;
    }

    /**
     * @return array{count: int, last_sent_at: int|null, locked_until: int|null}
     */
    private function readState(string $key): array
    {
        $raw = Cache::get($key);
        if (! is_array($raw)) {
            return $this->emptyState();
        }

        return [
            'count' => isset($raw['count']) ? (int) $raw['count'] : 0,
            'last_sent_at' => isset($raw['last_sent_at']) ? (int) $raw['last_sent_at'] : null,
            'locked_until' => isset($raw['locked_until']) ? (int) $raw['locked_until'] : null,
        ];
    }

    /**
     * @param  array{count: int, last_sent_at: int|null, locked_until: int|null}  $state
     */
    private function writeState(string $key, array $state): void
    {
        $now = $this->timestamp();
        $ttl = max(
            7200,
            ($state['locked_until'] ?? 0) > $now ? ($state['locked_until'] - $now) + 60 : 7200
        );
        Cache::put($key, $state, now()->addSeconds($ttl));
    }

    /**
     * @return array{count: int, last_sent_at: null, locked_until: null}
     */
    private function emptyState(): array
    {
        return ['count' => 0, 'last_sent_at' => null, 'locked_until' => null];
    }
}
