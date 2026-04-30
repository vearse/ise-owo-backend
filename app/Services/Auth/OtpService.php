<?php

namespace App\Services\Auth;

use App\Services\Sms\SmsMessageContext;
use App\Services\Sms\SmsService;
use App\Support\NigerianPhoneNormalizer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class OtpService
{
    private const CACHE_PREFIX = 'auth_otp:';

    private const TTL_SECONDS = 600;

    public function __construct(
        private SmsService $sms,
    ) {}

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
        $plain = (string) random_int(100000, 999999);
        $key = self::CACHE_PREFIX.$phone;
        Cache::put($key, password_hash($plain, PASSWORD_BCRYPT), now()->addSeconds(self::TTL_SECONDS));

        $message = "Your Ise Owo verification code is: {$plain}. Valid for 10 minutes.";
        info($message);

        if ($this->shouldSendSms()) {
            try {
                $this->sms->sendMessage(new SmsMessageContext($phone, $message));
            } catch (\Throwable $e) {
                Log::warning('OTP SMS failed', ['phone' => $phone, 'error' => $e->getMessage()]);
                // Allow request to succeed when SMS provider is misconfigured or down (OTP remains in cache).
                // if (! app()->environment('local', 'testing')) {
                //     throw $e;
                // }
            }
        } else {
            Log::info('OTP (SMS skipped — configure TERMII_API_KEY)', ['phone' => $phone, 'code' => $plain]);
        }

        return $phone;
    }

    public function matches(string $rawPhone, string $plainOtp): bool
    {
        $phone = $this->normalizePhone($rawPhone);
        $hash = Cache::get(self::CACHE_PREFIX.$phone);
        if (! is_string($hash) || $hash === '') {
            return false;
        }

        return password_verify($plainOtp, $hash);
    }

    public function forget(string $rawPhone): void
    {
        $phone = $this->normalizePhone($rawPhone);
        Cache::forget(self::CACHE_PREFIX.$phone);
    }

    public function verify(string $rawPhone, string $plainOtp): bool
    {
        if (! $this->matches($rawPhone, $plainOtp)) {
            return false;
        }
        $this->forget($rawPhone);

        return true;
    }

    private function shouldSendSms(): bool
    {
        $key = config('services.termii.api_key');

        return is_string($key) && $key !== '';
    }
}
