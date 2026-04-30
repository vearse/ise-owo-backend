<?php

namespace App\Services\Auth;

use App\Enums\UserType;
use App\Models\User;
use App\Services\Notifications\PushTokenService;
use App\Services\Referral\ReferralService;
use App\Support\NigerianPhoneNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService
{
    private const RESET_PREFIX = 'auth_reset_otp:';

    public function __construct(
        private OtpService $otp,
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
            return [
                'registration_required' => true,
                'phone' => $normalized,
            ];
        }

        $this->otp->forget($phone);
        $user->forceFill(['is_phone_verified' => true])->save();

        return array_merge($this->issueToken($user), ['registration_required' => false]);
    }

    /**
     * @param  array{name: string, phone: string, password: string, otp: string, user_type?: string, email?: ?string, referral_code?: ?string}  $data
     */
    public function register(array $data): array
    {
        if (! $this->otp->matches($data['phone'], $data['otp'])) {
            throw ValidationException::withMessages(['otp' => ['Invalid or expired OTP.']]);
        }

        $phone = NigerianPhoneNormalizer::normalize($data['phone']);
        $this->otp->forget($data['phone']);

        if (User::query()->where('phone', $phone)->exists()) {
            throw ValidationException::withMessages(['phone' => ['This phone is already registered.']]);
        }

        $type = isset($data['user_type']) ? UserType::tryFrom($data['user_type']) : UserType::User;
        if (! $type) {
            $type = UserType::User;
        }

        $username = $this->makeUniqueUsername($data['name'], $phone);

        return DB::transaction(function () use ($data, $phone, $type, $username): array {
            $user = User::query()->create([
                'name' => $data['name'],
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
        // || ! $user->password  || ! Hash::check($password, $user->password)
        $normalized = NigerianPhoneNormalizer::normalize($phone);
        $user = User::query()->where('phone', $normalized)->first();
        if (! $user ) {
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

        $plain = (string) random_int(100000, 999999);
        $user->forceFill([
            'reset_otp' => $plain,
            'reset_otp_expires_at' => now()->addMinutes(15),
        ])->save();

        if ($this->otpSendResetAvailable()) {
            try {
                app(\App\Services\Sms\SmsService::class)->sendMessage(
                    new \App\Services\Sms\SmsMessageContext(
                        $normalized,
                        "Your Ise Owo password reset code is: {$plain}. Valid for 15 minutes."
                    )
                );
            } catch (\Throwable) {
                \Illuminate\Support\Facades\Log::info('Reset OTP', ['phone' => $normalized, 'code' => $plain]);
            }
        } else {
            \Illuminate\Support\Facades\Log::info('Reset OTP', ['phone' => $normalized, 'code' => $plain]);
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

    private function otpSendResetAvailable(): bool
    {
        $key = config('services.termii.api_key');

        return is_string($key) && $key !== '';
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
