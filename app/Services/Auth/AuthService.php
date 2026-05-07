<?php

namespace App\Services\Auth;

use App\Enums\UserType;
use App\Models\User;
use App\Services\Notifications\PushTokenService;
use App\Services\Referral\ReferralService;
use App\Services\Sms\SmsMessageContext;
use App\Services\Sms\SmsService;
use App\Support\NigerianPhoneNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use RuntimeException;

class AuthService
{
    public function __construct(
        private OtpService $otp,
        private OtpSendRateLimiter $otpSendRateLimiter,
        private SmsService $sms,
        private ReferralService $referrals,
        private PushTokenService $pushTokens,
    ) {}

    public function requestOtp(string $phone): string
    {
        return $this->otp->sendLoginOtp($phone);
    }

    /**
     * @return array{user: User, token: string, token_type: string, registration_required?: bool}
     */
    public function verifyOtp(string $phone, string $code): array
    {
        if (! $this->otp->matches($phone, $code)) {
            throw ValidationException::withMessages(['code' => ['Invalid or expired OTP.']]);
        }

        $normalized = NigerianPhoneNormalizer::normalize($phone);
        $user = User::query()->where('phone', $normalized)->first();

        if (! $user) {
            $this->otp->clearLoginRateLimit($phone);

            return [
                'registration_required' => true,
                'phone' => $normalized,
            ];
        }

        $this->otp->forget($phone);
        $this->otp->clearLoginRateLimit($phone);

        $user->forceFill(['is_phone_verified' => true])->save();

        return array_merge($this->issueToken($user), ['registration_required' => false]);
    }

    /**
     * @param  array{first_name: string, last_name: string, phone: string, password: string, otp: string, middle_name?: ?string, user_type?: string, email?: ?string, referral_code?: ?string}  $data
     */
    public function register(array $data): array
    {
        if (! $this->otp->matches($data['phone'], $data['otp'])) {
            throw ValidationException::withMessages(['otp' => ['Invalid or expired OTP.']]);
        }

        $phone = NigerianPhoneNormalizer::normalize($data['phone']);
        $this->otp->forget($data['phone']);
        $this->otp->clearLoginRateLimit($data['phone']);

        if (User::query()->where('phone', $phone)->exists()) {
            throw ValidationException::withMessages(['phone' => ['This phone is already registered.']]);
        }

        $type = isset($data['user_type']) ? UserType::tryFrom($data['user_type']) : UserType::User;
        if (! $type) {
            $type = UserType::User;
        }

        $displayName = self::composeFullName(
            $data['first_name'],
            $data['middle_name'] ?? null,
            $data['last_name']
        );

        $username = $this->makeUniqueUsername($displayName, $phone);

        return DB::transaction(function () use ($data, $phone, $type, $username, $displayName): array {
            $user = User::query()->create([
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'last_name' => $data['last_name'],
                'name' => $displayName,
                'phone' => $phone,
                'email' => $data['email'] ?? null,
                'username' => $username,
                'password' => $data['password'],
                'user_type' => $type,
                'is_phone_verified' => true,
            ]);

            if ($type === UserType::Artisan) {
                $user->artisanProfile()->create([
                    'profile_status' => 'incomplete',
                ]);
            }

            $this->referrals->applyReferralToNewUser($user, $data['referral_code'] ?? null);

            return $this->issueToken($user->fresh());
        });
    }

    public function login(string $phone, string $password): array
    {
        $normalized = NigerianPhoneNormalizer::normalize($phone);
        $user = User::query()->where('phone', $normalized)->first();
        if (! $user || ! $user->password || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['phone' => ['Invalid phone or password.']]);
        }

        return $this->issueToken($user);
    }

    public function logout(User $user, ?string $expoPushToken = null): void
    {
        /** @var PersonalAccessToken|null $token */
        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        $this->pushTokens->revokeOptionalTokenOnLogout($user, $expoPushToken);
    }

    public function forgotPassword(string $phone): string
    {
        $normalized = NigerianPhoneNormalizer::normalize($phone);
        $user = User::query()->where('phone', $normalized)->first();
        if (! $user) {
            return $normalized;
        }

        $this->otpSendRateLimiter->validateBeforeSend($normalized, OtpSendRateLimiter::PURPOSE_PASSWORD_RESET);

        $plain = (string) random_int(100000, 999999);
        $message = "Your Ise Owo password reset code is: {$plain}. Valid for 15 minutes.";
        $sent = false;

        if ($this->shouldSendSms()) {
            try {
                $this->sms->sendMessage(new SmsMessageContext($normalized, $message));
                $sent = true;
            } catch (\Throwable $e) {
                Log::warning('Password reset SMS failed', [
                    'phone' => $this->maskPhone($normalized),
                    'error' => $e->getMessage(),
                ]);
                if (app()->environment('production')) {
                    throw new RuntimeException('Could not send reset SMS. Try again shortly.');
                }
            }
        } else {
            Log::info('Password reset SMS skipped (TERMII_API_KEY not set)', [
                'phone' => $this->maskPhone($normalized),
                'code' => $plain,
                'environment' => app()->environment(),
            ]);
            $sent = true;
        }

        if ($sent) {
            $user->forceFill([
                'reset_otp' => $plain,
                'reset_otp_expires_at' => now()->addMinutes(15),
            ])->save();
            $this->otpSendRateLimiter->recordSuccessfulSend($normalized, OtpSendRateLimiter::PURPOSE_PASSWORD_RESET);
        }

        return $normalized;
    }

    public function resetPassword(string $phone, string $code, string $password): void
    {
        $normalized = NigerianPhoneNormalizer::normalize($phone);
        $user = User::query()->where('phone', $normalized)->first();
        if (! $user || ! $user->reset_otp || ! $user->reset_otp_expires_at || $user->reset_otp_expires_at->isPast()) {
            throw ValidationException::withMessages(['code' => ['Invalid or expired reset code.']]);
        }
        if ($user->reset_otp !== $code) {
            throw ValidationException::withMessages(['code' => ['Invalid or expired reset code.']]);
        }

        $user->forceFill([
            'password' => $password,
            'reset_otp' => null,
            'reset_otp_expires_at' => null,
        ])->save();

        $this->otpSendRateLimiter->clear($normalized, OtpSendRateLimiter::PURPOSE_PASSWORD_RESET);
    }

    /**
     * @return array{user: User, token: string, token_type: string}
     */
    private function issueToken(User $user): array
    {
        $token = $user->createToken('api')->plainTextToken;

        return [
            'user' => $user->load('artisanProfile'),
            'token' => $token,
            'token_type' => 'Bearer',
        ];
    }

    private function shouldSendSms(): bool
    {
        $key = config('services.termii.api_key');

        return is_string($key) && $key !== '';
    }

    public static function composeFullName(string $first, ?string $middle, string $last): string
    {
        $parts = array_values(array_filter([
            trim($first),
            $middle !== null && trim($middle) !== '' ? trim($middle) : null,
            trim($last),
        ], static fn ($p) => $p !== null && $p !== ''));

        return trim(implode(' ', $parts));
    }

    private function maskPhone(string $e164): string
    {
        if (strlen($e164) <= 4) {
            return '****';
        }

        return substr($e164, 0, 4).'…'.substr($e164, -2);
    }

    private function makeUniqueUsername(string $name, string $phone): string
    {
        $base = Str::slug(Str::limit(trim($name), 24, ''));
        if ($base === '') {
            $base = 'user';
        }
        $digits = preg_replace('/\D/', '', $phone) ?? '';
        $suffix = strlen($digits) >= 4 ? substr($digits, -4) : (string) random_int(1000, 9999);
        $candidate = $base.'_'.$suffix;
        $n = 0;
        while (User::query()->where('username', $candidate)->exists()) {
            $n++;
            $candidate = $base.'_'.$suffix.'_'.$n;
        }

        return substr($candidate, 0, 64);
    }
}
