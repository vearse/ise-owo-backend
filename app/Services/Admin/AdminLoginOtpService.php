<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Mail\AdminLoginOtpMail;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Cookie;

final class AdminLoginOtpService
{
    private const SESSION_KEY = 'admin_login_pending';

    private const COOKIE_NAME = 'admin_trusted_device';

    private const OTP_PREFIX = 'admin_login_otp:v1:';

    private const TRUSTED_PREFIX = 'admin_trusted_device:v1:';

    private const ATTEMPTS_SUFFIX = ':attempts';

    public function isRequired(): bool
    {
        return (bool) config('admin.login_otp_required', false);
    }

    public function isTrustedDevice(Request $request, Admin $admin): bool
    {
        $token = $request->cookie(self::COOKIE_NAME);
        if (! is_string($token) || ! str_contains($token, '.')) {
            return false;
        }

        [$adminId, $secret] = explode('.', $token, 2);
        if ((int) $adminId !== $admin->id || $secret === '') {
            return false;
        }

        $hash = hash('sha256', $secret);
        $cachedAdminId = Cache::get(self::TRUSTED_PREFIX.$hash);

        return (int) $cachedAdminId === $admin->id;
    }

    /**
     * @return array{admin_id: int, remember: bool, remember_device: bool, email: string, expires_at: int}|null
     */
    public function pendingChallenge(Request $request): ?array
    {
        $data = $request->session()->get(self::SESSION_KEY);
        if (! is_array($data)) {
            return null;
        }

        $expiresAt = (int) ($data['expires_at'] ?? 0);
        if ($expiresAt <= now()->timestamp) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        $adminId = (int) ($data['admin_id'] ?? 0);
        $email = (string) ($data['email'] ?? '');
        if ($adminId <= 0 || $email === '') {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return [
            'admin_id' => $adminId,
            'remember' => (bool) ($data['remember'] ?? false),
            'remember_device' => (bool) ($data['remember_device'] ?? false),
            'email' => $email,
            'expires_at' => $expiresAt,
        ];
    }

    public function beginChallenge(Request $request, Admin $admin, bool $remember, bool $rememberDevice): void
    {
        $request->session()->put(self::SESSION_KEY, [
            'admin_id' => $admin->id,
            'remember' => $remember,
            'remember_device' => $rememberDevice,
            'email' => strtolower(trim((string) $admin->email)),
            'expires_at' => now()->addMinutes(15)->timestamp,
        ]);
    }

    public function clearChallenge(Request $request): void
    {
        $data = $request->session()->get(self::SESSION_KEY);
        if (is_array($data)) {
            $adminId = (int) ($data['admin_id'] ?? 0);
            if ($adminId > 0) {
                Cache::forget($this->otpKey($adminId));
                Cache::forget($this->otpKey($adminId).self::ATTEMPTS_SUFFIX);
            }
        }

        $request->session()->forget(self::SESSION_KEY);
    }

    public function send(Admin $admin): void
    {
        $email = strtolower(trim((string) $admin->email));
        if ($email === '') {
            throw new RuntimeException('Admin account has no email address.');
        }

        $this->validateBeforeSend($admin, $email);

        $ttl = max(60, (int) config('admin.login_otp_ttl_seconds', 900));
        $plain = (string) random_int(100000, 999999);
        $key = $this->otpKey($admin->id);

        Cache::put($key, password_hash($plain, PASSWORD_BCRYPT), now()->addSeconds($ttl));
        Cache::forget($key.self::ATTEMPTS_SUFFIX);

        if (! app()->environment('production')) {
            Log::info('Admin login OTP generated (non-production)', [
                'admin_id' => $admin->id,
                'email' => $this->maskEmail($email),
                'plain' => $plain,
            ]);
        }

        try {
            Mail::to($email)->send(new AdminLoginOtpMail($plain, $ttl));
        } catch (\Throwable $e) {
            Cache::forget($key);
            Log::warning('Admin login OTP mail failed', [
                'admin_id' => $admin->id,
                'email' => $this->maskEmail($email),
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException('Could not send login code. Try again shortly.', 0, $e);
        }

        $this->recordSuccessfulSend($admin, $email);
    }

    /**
     * @throws ValidationException
     */
    public function verify(Admin $admin, string $rawCode): void
    {
        $code = preg_replace('/\D/', '', $rawCode) ?? '';
        if (strlen($code) !== 6) {
            throw ValidationException::withMessages([
                'otp' => ['Enter the 6-digit code from your email.'],
            ]);
        }

        $key = $this->otpKey($admin->id);
        $hash = Cache::get($key);
        if (! is_string($hash) || $hash === '') {
            throw ValidationException::withMessages([
                'otp' => ['Code expired or not requested. Sign in again.'],
            ]);
        }

        $attemptKey = $key.self::ATTEMPTS_SUFFIX;
        $attempts = (int) Cache::get($attemptKey, 0);
        $maxAttempts = max(1, (int) config('admin.login_otp_max_verify_attempts', 5));
        if ($attempts >= $maxAttempts) {
            Cache::forget($key);
            Cache::forget($attemptKey);
            throw ValidationException::withMessages([
                'otp' => ['Too many incorrect attempts. Sign in again for a new code.'],
            ]);
        }

        if (! password_verify($code, $hash)) {
            Cache::put($attemptKey, $attempts + 1, now()->addHour());
            throw ValidationException::withMessages([
                'otp' => ['Incorrect code. Check your email and try again.'],
            ]);
        }

        Cache::forget($key);
        Cache::forget($attemptKey);
        $this->clearSendRateLimit($admin);
    }

    public function trustDeviceCookie(Admin $admin): Cookie
    {
        $secret = Str::random(64);
        $hash = hash('sha256', $secret);
        $days = max(1, (int) config('admin.login_otp_trusted_device_days', 30));
        Cache::put(self::TRUSTED_PREFIX.$hash, $admin->id, now()->addDays($days));

        return cookie(
            self::COOKIE_NAME,
            $admin->id.'.'.$secret,
            $days * 24 * 60,
            '/admin',
            null,
            (bool) config('session.secure', false),
            true,
            false,
            'lax',
        );
    }

    public function maskEmail(string $email): string
    {
        $parts = explode('@', strtolower(trim($email)), 2);
        if (count($parts) !== 2) {
            return '***';
        }

        $local = $parts[0];
        $domain = $parts[1];
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible.'***@'.$domain;
    }

    private function validateBeforeSend(Admin $admin, string $email): void
    {
        $rateKey = $this->rateLimitKey($admin);
        $state = Cache::get($rateKey);
        $state = is_array($state) ? $state : ['count' => 0, 'last_sent_at' => null, 'locked_until' => null];
        $now = (int) now()->timestamp;

        if (($state['locked_until'] ?? null) !== null && (int) $state['locked_until'] > $now) {
            throw new RuntimeException('Too many code requests. Try again later.');
        }

        $max = max(1, (int) config('admin.login_otp_max_sends_per_burst', 3));
        if ((int) ($state['count'] ?? 0) >= $max) {
            $lockoutMins = max(1, (int) config('admin.login_otp_lockout_minutes', 60));
            throw new RuntimeException("Too many code requests. Try again in about {$lockoutMins} minutes.");
        }

        $cooldown = max(1, (int) config('admin.login_otp_cooldown_seconds', 90));
        $lastSent = $state['last_sent_at'] ?? null;
        if ($lastSent !== null && ($now - (int) $lastSent) < $cooldown) {
            throw new RuntimeException('Please wait before requesting another code.');
        }
    }

    private function recordSuccessfulSend(Admin $admin, string $email): void
    {
        unset($email);

        $rateKey = $this->rateLimitKey($admin);
        $state = Cache::get($rateKey);
        $state = is_array($state) ? $state : ['count' => 0, 'last_sent_at' => null, 'locked_until' => null];
        $max = max(1, (int) config('admin.login_otp_max_sends_per_burst', 3));
        $newCount = (int) ($state['count'] ?? 0) + 1;
        $lockoutSecs = max(1, (int) config('admin.login_otp_lockout_minutes', 60)) * 60;
        $now = (int) now()->timestamp;
        $lockedUntil = $newCount >= $max ? $now + $lockoutSecs : null;

        Cache::put($rateKey, [
            'count' => $newCount,
            'last_sent_at' => $now,
            'locked_until' => $lockedUntil,
        ], now()->addHours(2));
    }

    private function clearSendRateLimit(Admin $admin): void
    {
        Cache::forget($this->rateLimitKey($admin));
    }

    private function otpKey(int $adminId): string
    {
        return self::OTP_PREFIX.$adminId;
    }

    private function rateLimitKey(Admin $admin): string
    {
        return self::OTP_PREFIX.'rl:'.$admin->id;
    }
}
