<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Mail\EmailVerificationOtpMail;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class EmailVerificationService
{
    private const CACHE_PREFIX = 'email_verify_otp:v1:';

    private const ATTEMPTS_SUFFIX = ':attempts';

    /**
     * @throws HttpResponseException
     */
    public function send(User $user): void
    {
        $email = strtolower(trim((string) $user->email));
        if ($email === '') {
            throw ValidationException::withMessages([
                'email' => ['Add an email address to your profile before verifying.'],
            ]);
        }

        if ($user->email_verified_at !== null) {
            throw ValidationException::withMessages([
                'email' => ['This email is already verified.'],
            ]);
        }

        $this->validateBeforeSend($user, $email);

        $ttl = max(60, (int) config('email_verification.ttl_seconds', 900));
        $plain = (string) random_int(100000, 999999);
        $key = $this->otpKey($user, $email);

        Cache::put($key, password_hash($plain, PASSWORD_BCRYPT), now()->addSeconds($ttl));
        Cache::forget($key.self::ATTEMPTS_SUFFIX);

        if (! app()->environment('production')) {
            Log::info('Email verification OTP generated (non-production)', [
                'user_id' => $user->id,
                'email' => $this->maskEmail($email),
                'plain' => $plain,
            ]);
        }

        try {
            Mail::to($email)->send(new EmailVerificationOtpMail($plain, $ttl));
        } catch (\Throwable $e) {
            Cache::forget($key);
            Log::warning('Email verification OTP mail failed', [
                'user_id' => $user->id,
                'email' => $this->maskEmail($email),
                'error' => $e->getMessage(),
            ]);

            if (app()->environment('production')) {
                throw new RuntimeException('Could not send verification email. Try again shortly.');
            }
        }

        $this->recordSuccessfulSend($user, $email);
    }

    /**
     * @throws ValidationException
     */
    public function verify(User $user, string $rawCode): void
    {
        $email = strtolower(trim((string) $user->email));
        if ($email === '') {
            throw ValidationException::withMessages([
                'code' => ['Add an email address to your profile before verifying.'],
            ]);
        }

        $code = preg_replace('/\D/', '', $rawCode) ?? '';
        if (strlen($code) !== 6) {
            throw ValidationException::withMessages([
                'code' => ['Enter the 6-digit code from your email.'],
            ]);
        }

        $key = $this->otpKey($user, $email);
        $hash = Cache::get($key);
        if (! is_string($hash) || $hash === '') {
            throw ValidationException::withMessages([
                'code' => ['Code expired or not requested. Request a new code.'],
            ]);
        }

        $attemptKey = $key.self::ATTEMPTS_SUFFIX;
        $attempts = (int) Cache::get($attemptKey, 0);
        $maxAttempts = max(1, (int) config('email_verification.max_verify_attempts', 5));
        if ($attempts >= $maxAttempts) {
            Cache::forget($key);
            Cache::forget($attemptKey);
            throw ValidationException::withMessages([
                'code' => ['Too many incorrect attempts. Request a new code.'],
            ]);
        }

        if (! password_verify($code, $hash)) {
            Cache::put($attemptKey, $attempts + 1, now()->addHour());
            throw ValidationException::withMessages([
                'code' => ['Incorrect code. Check your email and try again.'],
            ]);
        }

        Cache::forget($key);
        Cache::forget($attemptKey);
        $this->clearSendRateLimit($user, $email);
    }

    /**
     * @throws HttpResponseException
     */
    private function validateBeforeSend(User $user, string $email): void
    {
        $rateKey = $this->rateLimitKey($user, $email);
        $state = Cache::get($rateKey);
        $state = is_array($state) ? $state : ['count' => 0, 'last_sent_at' => null, 'locked_until' => null];
        $now = (int) now()->timestamp;

        if (($state['locked_until'] ?? null) !== null && (int) $state['locked_until'] > $now) {
            throw new HttpResponseException(
                response()->unprocessableEntity(
                    'Too many code requests. Try again later.',
                    ['code' => 'email_otp_locked']
                )
            );
        }

        $max = max(1, (int) config('email_verification.max_sends_per_burst', 3));
        if ((int) ($state['count'] ?? 0) >= $max) {
            $lockoutMins = max(1, (int) config('email_verification.lockout_minutes', 60));
            $lockedUntil = $now + ($lockoutMins * 60);
            Cache::put($rateKey, [
                'count' => (int) $state['count'],
                'last_sent_at' => $state['last_sent_at'],
                'locked_until' => $lockedUntil,
            ], now()->addSeconds($lockedUntil - $now + 60));

            throw new HttpResponseException(
                response()->unprocessableEntity(
                    "Too many code requests. Try again in about {$lockoutMins} minutes.",
                    ['code' => 'email_otp_locked']
                )
            );
        }

        $cooldown = max(1, (int) config('email_verification.cooldown_seconds', 90));
        $lastSent = $state['last_sent_at'] ?? null;
        if ($lastSent !== null && ($now - (int) $lastSent) < $cooldown) {
            $retry = $cooldown - ($now - (int) $lastSent);
            throw new HttpResponseException(
                response()->unprocessableEntity(
                    'Please wait before requesting another code.',
                    [
                        'code' => 'email_otp_cooldown',
                        'retry_after_seconds' => max(1, $retry),
                    ]
                )
            );
        }
    }

    private function recordSuccessfulSend(User $user, string $email): void
    {
        $rateKey = $this->rateLimitKey($user, $email);
        $state = Cache::get($rateKey);
        $state = is_array($state) ? $state : ['count' => 0, 'last_sent_at' => null, 'locked_until' => null];
        $max = max(1, (int) config('email_verification.max_sends_per_burst', 3));
        $newCount = (int) ($state['count'] ?? 0) + 1;
        $lockoutSecs = max(1, (int) config('email_verification.lockout_minutes', 60)) * 60;
        $now = (int) now()->timestamp;
        $lockedUntil = $newCount >= $max ? $now + $lockoutSecs : null;

        Cache::put($rateKey, [
            'count' => $newCount,
            'last_sent_at' => $now,
            'locked_until' => $lockedUntil,
        ], now()->addHours(2));
    }

    private function clearSendRateLimit(User $user, string $email): void
    {
        Cache::forget($this->rateLimitKey($user, $email));
    }

    private function otpKey(User $user, string $email): string
    {
        return self::CACHE_PREFIX.$user->id.':'.hash('sha256', $email);
    }

    private function rateLimitKey(User $user, string $email): string
    {
        return self::CACHE_PREFIX.'rl:'.$user->id.':'.hash('sha256', $email);
    }

    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return '***';
        }
        $local = $parts[0];
        $domain = $parts[1];
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible.'***@'.$domain;
    }
}
