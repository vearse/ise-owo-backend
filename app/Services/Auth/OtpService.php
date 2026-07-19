<?php

namespace App\Services\Auth;

use App\Mail\DeviceLoginOtpMail;
use App\Models\User;
use App\Services\Sms\SmsMessageContext;
use App\Services\Sms\SmsService;
use App\Support\NigerianPhoneNormalizer;
use App\Support\Sms\SmsConfig;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class OtpService
{
    private const CACHE_PREFIX = 'auth_otp:';

    private const DEVICE_LOGIN_PREFIX = 'auth_otp:device_login:';

    public function __construct(
        private SmsService $sms,
        private OtpSendRateLimiter $otpSendRateLimiter,
    ) {}

    /**
     * Cache key for the normalized E.164 value (hash avoids store-specific issues with "+" / punctuation).
     */
    public static function cacheKeyForNormalizedPhone(string $normalizedE164): string
    {
        return self::CACHE_PREFIX.hash('sha256', $normalizedE164);
    }

    public function normalizePhone(string $raw): string
    {
        return NigerianPhoneNormalizer::normalize($raw);
    }

    /**
     * Generate OTP, store hashed in cache, send SMS (skipped in local/testing when Termii not configured).
     */
    public function sendLoginOtp(string $rawPhone): string
    {
        $phone = $this->normalizePhone($rawPhone);
        $this->otpSendRateLimiter->validateBeforeSend($phone, OtpSendRateLimiter::PURPOSE_LOGIN);

        $ttl = max(60, (int) config('otp.login_ttl_seconds', 900));

        $plain = (string) random_int(100000, 999999);
        $key = self::cacheKeyForNormalizedPhone($phone);
        Cache::put($key, password_hash($plain, PASSWORD_BCRYPT), now()->addSeconds($ttl));

        $mins = max(1, (int) ceil($ttl / 60));
        $minuteLabel = $mins === 1 ? 'minute' : 'minutes';
        $message = "Your Ise Owo verification code is: {$plain}. Expires in  {$mins} {$minuteLabel}. Do not share this code with anyone.";
        if (! app()->environment('production')) {
            Log::info('OTP generated (non-production)', [
                'phone' => $this->maskPhone($phone),
                'plain' => $plain,
                'purpose' => OtpSendRateLimiter::PURPOSE_LOGIN,
            ]);
        }

        $sent = false;

        if ($this->shouldSendSms()) {
            try {
                $this->sms->sendMessage(new SmsMessageContext($phone, $message));
                $sent = true;
            } catch (\Throwable $e) {
                Log::warning('OTP SMS failed', [
                    'phone' => $this->maskPhone($phone),
                    'error' => $e->getMessage(),
                ]);
                if (app()->environment('production')) {
                    Cache::forget($key);
                    throw new RuntimeException('Could not send verification SMS. Try again shortly.');
                }
                // Non-production: keep cached OTP so verify/register still work using the logged code.
            }
        } else {
            if (app()->environment('production')) {
                Cache::forget($key);
                throw new RuntimeException('Could not send verification SMS. Try again shortly.');
            }

            Log::info('OTP SMS skipped (SMS provider not configured)', [
                'phone' => $this->maskPhone($phone),
                'purpose' => OtpSendRateLimiter::PURPOSE_LOGIN,
                'provider' => SmsConfig::defaultProvider(),
            ]);
            $sent = true;
        }

        if ($sent) {
            $this->otpSendRateLimiter->recordSuccessfulSend($phone, OtpSendRateLimiter::PURPOSE_LOGIN);
        }

        return $phone;
    }

    public static function deviceLoginCacheKeyForNormalizedPhone(string $normalizedE164): string
    {
        return self::DEVICE_LOGIN_PREFIX.hash('sha256', $normalizedE164);
    }

    /**
     * OTP for untrusted-device login (separate cache from registration OTP).
     *
     * Prefers verified email when available; pass `$channel = 'sms'` to force phone.
     *
     * @return array{phone: string, channel: 'email'|'sms', destination_masked: string}
     */
    public function sendDeviceLoginOtp(User $user, ?string $channel = null): array
    {
        $phone = $this->normalizePhone((string) $user->phone);
        $this->otpSendRateLimiter->validateBeforeSend($phone, OtpSendRateLimiter::PURPOSE_DEVICE_LOGIN);

        $resolvedChannel = $this->resolvePreferredOtpChannel($user, $channel);
        $ttl = max(60, (int) config('otp.login_ttl_seconds', 900));

        $plain = (string) random_int(100000, 999999);
        $key = self::deviceLoginCacheKeyForNormalizedPhone($phone);
        Cache::put($key, password_hash($plain, PASSWORD_BCRYPT), now()->addSeconds($ttl));

        $mins = max(1, (int) ceil($ttl / 60));
        $minuteLabel = $mins === 1 ? 'minute' : 'minutes';
        $smsBody = "Your Ise Owo login code is: {$plain}. Expires in {$mins} {$minuteLabel}. Do not share this code with anyone.";

        if (! app()->environment('production')) {
            Log::info('OTP generated (non-production)', [
                'phone' => $this->maskPhone($phone),
                'plain' => $plain,
                'purpose' => OtpSendRateLimiter::PURPOSE_DEVICE_LOGIN,
                'channel' => $resolvedChannel,
            ]);
        }

        $sent = false;

        if ($resolvedChannel === 'email') {
            $email = strtolower(trim((string) $user->email));
            try {
                Mail::to($email)->send(new DeviceLoginOtpMail($plain, $ttl));
                $sent = true;
            } catch (\Throwable $e) {
                Log::warning('Device login OTP email failed; falling back to SMS', [
                    'phone' => $this->maskPhone($phone),
                    'email' => $this->maskEmail($email),
                    'error' => $e->getMessage(),
                ]);
                $resolvedChannel = 'sms';
            }
        }

        if ($resolvedChannel === 'sms') {
            $sent = $this->dispatchDeviceLoginSms($phone, $smsBody, $key);
        }

        if ($sent) {
            $this->otpSendRateLimiter->recordSuccessfulSend($phone, OtpSendRateLimiter::PURPOSE_DEVICE_LOGIN);
        }

        return [
            'phone' => $phone,
            'channel' => $resolvedChannel,
            'destination_masked' => $resolvedChannel === 'email'
                ? $this->maskEmail(strtolower(trim((string) $user->email)))
                : $this->maskPhone($phone),
        ];
    }

    /**
     * @param  'email'|'sms'|null  $channel
     * @return 'email'|'sms'
     */
    public function resolvePreferredOtpChannel(User $user, ?string $channel): string
    {
        $requested = $channel !== null ? strtolower(trim($channel)) : null;
        if ($requested === 'sms') {
            return 'sms';
        }
        if ($requested === 'email' && $this->userHasVerifiedEmail($user)) {
            return 'email';
        }
        if ($this->userHasVerifiedEmail($user)) {
            return 'email';
        }

        return 'sms';
    }

    public function userHasVerifiedEmail(User $user): bool
    {
        $email = $user->email !== null ? strtolower(trim((string) $user->email)) : '';
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        return $user->email_verified_at !== null;
    }

    public function maskDestinationEmail(string $email): string
    {
        return $this->maskEmail($email);
    }

    public function maskDestinationPhone(string $e164): string
    {
        return $this->maskPhone($e164);
    }

    private function dispatchDeviceLoginSms(string $phone, string $message, string $cacheKey): bool
    {
        if ($this->shouldSendSms()) {
            try {
                $this->sms->sendMessage(new SmsMessageContext($phone, $message));

                return true;
            } catch (\Throwable $e) {
                Log::warning('Device login OTP SMS failed', [
                    'phone' => $this->maskPhone($phone),
                    'error' => $e->getMessage(),
                ]);
                if (app()->environment('production')) {
                    Cache::forget($cacheKey);
                    throw new RuntimeException('Could not send verification SMS. Try again shortly.');
                }

                return true;
            }
        }

        if (app()->environment('production')) {
            Cache::forget($cacheKey);
            throw new RuntimeException('Could not send verification SMS. Try again shortly.');
        }

        Log::info('Device login OTP SMS skipped (SMS provider not configured)', [
            'phone' => $this->maskPhone($phone),
            'purpose' => OtpSendRateLimiter::PURPOSE_DEVICE_LOGIN,
            'provider' => SmsConfig::defaultProvider(),
        ]);

        return true;
    }

    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return '***';
        }
        $local = $parts[0];
        $domain = $parts[1];
        $keep = min(2, max(1, (int) floor(strlen($local) / 3)));
        $maskedLocal = substr($local, 0, $keep).str_repeat('*', max(3, strlen($local) - $keep));

        return $maskedLocal.'@'.$domain;
    }

    public function matchesDeviceLogin(string $rawPhone, string $plainOtp): bool
    {
        $phone = $this->normalizePhone($rawPhone);
        $hash = Cache::get(self::deviceLoginCacheKeyForNormalizedPhone($phone));
        if (! is_string($hash) || $hash === '') {
            return false;
        }

        return password_verify($plainOtp, $hash);
    }

    public function forgetDeviceLogin(string $rawPhone): void
    {
        $phone = $this->normalizePhone($rawPhone);
        Cache::forget(self::deviceLoginCacheKeyForNormalizedPhone($phone));
    }

    public function clearDeviceLoginRateLimit(string $rawPhone): void
    {
        $this->otpSendRateLimiter->clear(
            $this->normalizePhone($rawPhone),
            OtpSendRateLimiter::PURPOSE_DEVICE_LOGIN,
        );
    }

    public function matches(string $rawPhone, string $plainOtp): bool
    {
        $phone = $this->normalizePhone($rawPhone);
        $hash = Cache::get(self::cacheKeyForNormalizedPhone($phone));
        if (! is_string($hash) || $hash === '') {
            return false;
        }

        return password_verify($plainOtp, $hash);
    }

    public function forget(string $rawPhone): void
    {
        $phone = $this->normalizePhone($rawPhone);
        Cache::forget(self::cacheKeyForNormalizedPhone($phone));
    }

    public function verify(string $rawPhone, string $plainOtp): bool
    {
        if (! $this->matches($rawPhone, $plainOtp)) {
            return false;
        }
        $this->forget($rawPhone);

        return true;
    }

    public function clearLoginRateLimit(string $rawPhone): void
    {
        $this->otpSendRateLimiter->clear($this->normalizePhone($rawPhone), OtpSendRateLimiter::PURPOSE_LOGIN);
    }

    private function shouldSendSms(): bool
    {
        return SmsConfig::isConfigured();
    }

    private function maskPhone(string $e164): string
    {
        if (strlen($e164) <= 4) {
            return '****';
        }

        return substr($e164, 0, 4).'…'.substr($e164, -2);
    }
}
