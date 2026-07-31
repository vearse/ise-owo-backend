<?php

namespace App\Services\Auth;

use App\Mail\PasswordResetOtpMail;
use App\Mail\PinResetOtpMail;
use App\Enums\UserType;
use App\Events\Auth\NewDeviceLoginDetected;
use App\Events\Auth\TrustedDeviceAdded;
use App\Models\User;
use App\Services\Artisan\ArtisanProfileService;
use App\Services\Audit\AuditService;
use App\Services\Engagement\ReEngagementService;
use App\Services\Notifications\PushTokenService;
use App\Services\Referral\ReferralService;
use App\Services\Wallet\WalletProvisioner;
use App\Services\Sms\SmsMessageContext;
use App\Services\Sms\SmsService;
use App\Support\ActiveUserGuard;
use App\Support\Auth\AuthVerificationBypass;
use App\Support\Auth\DeviceContext;
use App\Support\NigerianPhoneNormalizer;
use App\Support\Sms\SmsConfig;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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
        private ArtisanProfileService $artisanProfiles,
        private AuditService $audit,
        private ReEngagementService $reEngagement,
        private WalletProvisioner $walletProvisioner,
        private CredentialAttemptService $credentialAttempts,
        private TrustedDeviceService $trustedDevices,
    ) {}

    public function requestOtp(string $phone): string
    {
        $normalized = NigerianPhoneNormalizer::normalize($phone);
        if (User::query()->where('phone', $normalized)->exists()) {
            throw new HttpResponseException(
                response()->unprocessableEntity(
                    'This phone is already registered. Please log in instead.',
                    [
                        'code' => 'phone_already_registered',
                        'phone' => $normalized,
                    ]
                )
            );
        }

        $this->audit->log(
            action: 'auth.otp_requested',
            metadata: ['phone' => $this->maskPhone($normalized), 'purpose' => 'registration'],
        );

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

        ActiveUserGuard::ensureCanAuthenticate($user);

        $user->forceFill(['is_phone_verified' => true])->save();

        $this->audit->logAuth(
            action: 'auth.login',
            actor: $user,
            metadata: ['method' => 'otp'],
        );

        return array_merge($this->issueToken($user), ['registration_required' => false]);
    }

    /**
     * @param  array{first_name: string, last_name: string, phone: string, password: string, otp: string, middle_name?: ?string, user_type?: string, email?: ?string, referral_code?: ?string, lga_id?: ?int, state_id?: ?int, street_address?: ?string, brand_name?: ?string, device_id?: ?string, platform?: ?string, device_name?: ?string, app_version?: ?string}  $data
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

        $middleNorm = isset($data['middle_name']) && trim((string) $data['middle_name']) !== ''
            ? trim((string) $data['middle_name'])
            : null;
        $publicDisplayName = self::composeDisplayName($data['first_name'], $data['last_name']);

        $username = $this->makeUniqueUsername($publicDisplayName);

        return DB::transaction(function () use ($data, $phone, $type, $username, $middleNorm, $publicDisplayName): array {
            $user = User::query()->create([
                'first_name' => $data['first_name'],
                'middle_name' => $middleNorm,
                'last_name' => $data['last_name'],
                'name' => $publicDisplayName,
                'phone' => $phone,
                'email' => $data['email'] ?? null,
                'username' => $username,
                'password' => $data['password'],
                'user_type' => $type,
                'is_phone_verified' => true,
            ]);

            if ($type === UserType::Artisan) {
                $profile = $user->artisanProfile()->create([
                    'profile_status' => 'incomplete',
                ]);
                $lgaId = isset($data['lga_id']) ? (int) $data['lga_id'] : 0;
                if ($lgaId > 0) {
                    $this->artisanProfiles->setCoverage($profile, $lgaId, []);
                }
                $street = isset($data['street_address']) ? trim((string) $data['street_address']) : '';
                $brand = isset($data['brand_name']) ? trim((string) $data['brand_name']) : '';
                $brandNorm = $brand !== '' ? mb_substr($brand, 0, 120) : null;
                $profile->refresh();
                $profile->forceFill(array_filter([
                    'work_address' => $street !== '' ? $street : null,
                    'brand_name' => $brandNorm,
                ], fn ($v) => $v !== null))->save();
            }

            $this->referrals->applyReferralToNewUser($user, $data['referral_code'] ?? null);

            $this->walletProvisioner->forUser($user);

            $this->audit->logAuth(
                action: 'auth.register',
                actor: $user,
                metadata: ['user_type' => $type->value],
            );

            $deviceContext = $this->deviceContextFromArray($data);
            if ($deviceContext->hasDeviceId()) {
                $this->trustedDevices->trustDevice($user, $deviceContext);
                $this->audit->logAuth(
                    action: 'auth.login.device_trusted',
                    actor: $user,
                    metadata: ['source' => 'registration'],
                );
            }

            return $this->issueToken($user->fresh());
        });
    }

    /**
     * @return array{user?: User, token?: string, token_type?: string, token_expires_at?: string, otp_required?: bool, login_session_token?: string, phone?: string, otp_channel?: string, otp_destination_masked?: string}
     */
    public function login(string $phone, string $password, ?DeviceContext $device = null): array
    {
        $device ??= new DeviceContext(null, null);

        $normalized = NigerianPhoneNormalizer::normalize($phone);
        $user = User::query()->where('phone', $normalized)->first();
        if (! $user || ! $user->password) {
            throw ValidationException::withMessages([
                'phone' => [CredentialAttemptService::INVALID_LOGIN_CREDENTIALS_MESSAGE],
                'password' => [CredentialAttemptService::INVALID_LOGIN_CREDENTIALS_MESSAGE],
            ]);
        }

        $this->credentialAttempts->assertPasswordNotLocked($user);

        if (! Hash::check($password, $user->password)) {
            $this->credentialAttempts->recordLoginPasswordFailure($user);
        }

        $this->credentialAttempts->clearPasswordFailures($user);

        ActiveUserGuard::ensureCanAuthenticate($user);

        if (AuthVerificationBypass::userIsBypass($user)) {
            $this->audit->logAuth(
                action: 'auth.login',
                actor: $user,
                metadata: ['method' => 'password', 'verification_bypass' => true],
            );

            return $this->issueToken($user);
        }

        $deviceHash = $this->trustedDevices->resolveHash($device);

        if ($this->trustedDevices->isTrusted($user, $deviceHash)) {
            $this->trustedDevices->touchDevice($user, $device);

            $this->audit->logAuth(
                action: 'auth.login',
                actor: $user,
                metadata: ['method' => 'password', 'trusted_device' => true],
            );

            return $this->issueToken($user);
        }

        $loginSessionToken = $this->trustedDevices->createLoginChallenge($user->id, $deviceHash);

        try {
            $delivery = $this->otp->sendDeviceLoginOtp($user);
        } catch (RuntimeException $e) {
            throw $e;
        }

        $this->audit->logAuth(
            action: 'auth.login.otp_required',
            actor: $user,
            metadata: ['method' => 'password', 'otp_channel' => $delivery['channel']],
        );

        return [
            'otp_required' => true,
            'login_session_token' => $loginSessionToken,
            'phone' => $delivery['phone'],
            'otp_channel' => $delivery['channel'],
            'otp_destination_masked' => $delivery['destination_masked'],
        ];
    }

    /**
     * @return array{user: User, token: string, token_type: string, token_expires_at: string}
     */
    public function verifyLoginOtp(
        string $phone,
        string $code,
        string $loginSessionToken,
        bool $rememberDevice,
        DeviceContext $device,
    ): array {
        if (! $this->otp->matchesDeviceLogin($phone, $code)) {
            throw ValidationException::withMessages(['code' => ['Invalid or expired OTP.']]);
        }

        $normalized = NigerianPhoneNormalizer::normalize($phone);
        $user = User::query()->where('phone', $normalized)->first();
        if (! $user) {
            throw ValidationException::withMessages(['phone' => ['Invalid phone or password.']]);
        }

        $challenge = $this->trustedDevices->consumeLoginChallenge($loginSessionToken);
        if ($challenge === null || $challenge['user_id'] !== $user->id) {
            throw ValidationException::withMessages([
                'login_session_token' => ['Login session expired. Please sign in again.'],
            ]);
        }

        $requestHash = $this->trustedDevices->resolveHash($device);
        $challengeHash = $challenge['device_id_hash'] ?? null;
        if ($challengeHash !== null && $requestHash !== null && $challengeHash !== $requestHash) {
            throw ValidationException::withMessages([
                'device_id' => ['Device mismatch. Please sign in again.'],
            ]);
        }

        $wasTrusted = $this->trustedDevices->isTrusted($user, $requestHash);

        $this->otp->forgetDeviceLogin($phone);
        $this->otp->clearDeviceLoginRateLimit($phone);

        ActiveUserGuard::ensureCanAuthenticate($user);

        if ($rememberDevice && $device->hasDeviceId()) {
            $trusted = $this->trustedDevices->trustDevice($user, $device);
            $this->audit->logAuth(
                action: 'auth.login.device_trusted',
                actor: $user,
                metadata: ['source' => 'remember_device', 'trusted_device_id' => $trusted->id],
            );
            event(new TrustedDeviceAdded($user, $trusted));
        }

        if (! $wasTrusted) {
            $this->audit->logAuth(
                action: 'auth.login.new_device',
                actor: $user,
                metadata: ['remember_device' => $rememberDevice],
            );
            event(new NewDeviceLoginDetected($user, $device, $rememberDevice));
        }

        $this->audit->logAuth(
            action: 'auth.login',
            actor: $user,
            metadata: ['method' => 'password_otp'],
        );

        return $this->issueToken($user);
    }

    /**
     * @return array{phone: string, otp_channel: string, otp_destination_masked: string}
     */
    public function resendLoginOtp(string $loginSessionToken, ?string $channel = null): array
    {
        $challenge = $this->trustedDevices->peekLoginChallenge($loginSessionToken);
        if ($challenge === null) {
            throw ValidationException::withMessages([
                'login_session_token' => ['Login session expired. Please sign in again.'],
            ]);
        }

        $user = User::query()->find($challenge['user_id']);
        if (! $user instanceof User) {
            throw ValidationException::withMessages([
                'login_session_token' => ['Login session expired. Please sign in again.'],
            ]);
        }

        ActiveUserGuard::ensureCanAuthenticate($user);

        $this->trustedDevices->refreshLoginChallenge($loginSessionToken);

        $delivery = $this->otp->sendDeviceLoginOtp($user, $channel);

        return [
            'phone' => $delivery['phone'],
            'otp_channel' => $delivery['channel'],
            'otp_destination_masked' => $delivery['destination_masked'],
        ];
    }

    public function logout(User $user, ?string $expoPushToken = null): void
    {
        /** @var PersonalAccessToken|null $token */
        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        $this->pushTokens->revokeOptionalTokenOnLogout($user, $expoPushToken);

        $this->audit->logAuth(action: 'auth.logout', actor: $user);
    }

    /**
     * @return array{phone: string, otp_channel: string, otp_destination_masked: string}
     */
    public function forgotPassword(string $phone, ?string $channel = null): array
    {
        $normalized = NigerianPhoneNormalizer::normalize($phone);

        $this->otpSendRateLimiter->validateBeforeSend($normalized, OtpSendRateLimiter::PURPOSE_PASSWORD_RESET);

        $user = User::query()->where('phone', $normalized)->first();
        if (! $user) {
            // Same API response as a successful send; do not reveal whether the phone is registered.
            $this->otpSendRateLimiter->recordSuccessfulSend($normalized, OtpSendRateLimiter::PURPOSE_PASSWORD_RESET);

            return [
                'phone' => $normalized,
                'otp_channel' => 'sms',
                'otp_destination_masked' => $this->otp->maskDestinationPhone($normalized),
            ];
        }

        $ttlMinutes = 20;
        $plain = (string) random_int(100000, 999999);
        $message = "Your Ise Owo password reset code is: {$plain}. Expires in {$ttlMinutes} minutes. Do not share this code with anyone.";
        $delivery = $this->deliverResetOtp(
            user: $user,
            plain: $plain,
            smsBody: $message,
            purpose: OtpSendRateLimiter::PURPOSE_PASSWORD_RESET,
            channel: $channel,
            mail: new PasswordResetOtpMail($plain, $ttlMinutes),
            logLabel: 'Password reset',
        );

        if ($delivery['sent']) {
            $user->forceFill([
                'reset_otp' => $plain,
                'reset_otp_expires_at' => now()->addMinutes($ttlMinutes),
            ])->save();
            $this->otpSendRateLimiter->recordSuccessfulSend($normalized, OtpSendRateLimiter::PURPOSE_PASSWORD_RESET);
        }

        $this->audit->log(
            action: 'auth.password_reset_requested',
            metadata: [
                'phone' => $this->maskPhone($normalized),
                'otp_channel' => $delivery['channel'],
            ],
        );

        return [
            'phone' => $normalized,
            'otp_channel' => $delivery['channel'],
            'otp_destination_masked' => $delivery['destination_masked'],
        ];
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

        ActiveUserGuard::ensureCanAuthenticate($user);

        $user->forceFill([
            'password' => $password,
            'reset_otp' => null,
            'reset_otp_expires_at' => null,
            'pin_hash' => null,
            'pin_set_at' => null,
            'require_pin_for_sensitive_actions' => false,
            'password_failed_attempts' => 0,
            'password_locked_at' => null,
            'pin_failed_attempts' => 0,
            'pin_locked_at' => null,
        ])->save();

        $user->tokens()->delete();
        $this->trustedDevices->revokeAllForUser($user, 'password_reset');

        $this->otpSendRateLimiter->clear($normalized, OtpSendRateLimiter::PURPOSE_PASSWORD_RESET);

        $this->audit->logAuth(action: 'auth.password_reset', actor: $user);
    }

    /**
     * @return array{phone: string, otp_channel: string, otp_destination_masked: string}
     */
    public function forgotPin(string $phone, ?string $channel = null): array
    {
        $normalized = NigerianPhoneNormalizer::normalize($phone);

        $this->otpSendRateLimiter->validateBeforeSend($normalized, OtpSendRateLimiter::PURPOSE_PIN_RESET);

        $user = User::query()->where('phone', $normalized)->first();
        if (! $user) {
            $this->otpSendRateLimiter->recordSuccessfulSend($normalized, OtpSendRateLimiter::PURPOSE_PIN_RESET);

            return [
                'phone' => $normalized,
                'otp_channel' => 'sms',
                'otp_destination_masked' => $this->otp->maskDestinationPhone($normalized),
            ];
        }

        $ttlMinutes = 15;
        $plain = (string) random_int(100000, 999999);
        $message = "Your Ise Owo PIN reset code is: {$plain}. Expires in {$ttlMinutes} minutes. Do not share this code with anyone.";
        $delivery = $this->deliverResetOtp(
            user: $user,
            plain: $plain,
            smsBody: $message,
            purpose: OtpSendRateLimiter::PURPOSE_PIN_RESET,
            channel: $channel,
            mail: new PinResetOtpMail($plain, $ttlMinutes),
            logLabel: 'PIN reset',
        );

        if ($delivery['sent']) {
            $user->forceFill([
                'pin_reset_otp' => $plain,
                'pin_reset_otp_expires_at' => now()->addMinutes($ttlMinutes),
            ])->save();
            $this->otpSendRateLimiter->recordSuccessfulSend($normalized, OtpSendRateLimiter::PURPOSE_PIN_RESET);
        }

        $this->audit->log(
            action: 'auth.pin_reset_requested',
            metadata: [
                'phone' => $this->maskPhone($normalized),
                'otp_channel' => $delivery['channel'],
            ],
        );

        return [
            'phone' => $normalized,
            'otp_channel' => $delivery['channel'],
            'otp_destination_masked' => $delivery['destination_masked'],
        ];
    }

    public function resetPin(string $phone, string $code, string $pin, string $pinConfirmation): void
    {
        $normalized = NigerianPhoneNormalizer::normalize($phone);
        $user = User::query()->where('phone', $normalized)->first();
        if (! $user || ! $user->pin_reset_otp || ! $user->pin_reset_otp_expires_at || $user->pin_reset_otp_expires_at->isPast()) {
            throw ValidationException::withMessages(['code' => ['Invalid or expired reset code.']]);
        }
        if ($user->pin_reset_otp !== $code) {
            throw ValidationException::withMessages(['code' => ['Invalid or expired reset code.']]);
        }

        ActiveUserGuard::ensureCanAuthenticate($user);

        $this->validateNewPin($pin, $pinConfirmation);

        $user->forceFill([
            'pin_hash' => $this->normalizePinDigits($pin),
            'pin_set_at' => now(),
            'pin_reset_otp' => null,
            'pin_reset_otp_expires_at' => null,
            'pin_failed_attempts' => 0,
            'pin_locked_at' => null,
        ])->save();

        $this->otpSendRateLimiter->clear($normalized, OtpSendRateLimiter::PURPOSE_PIN_RESET);

        $this->audit->logAuth(action: 'auth.pin_reset', actor: $user);
    }

    public function setPinFirstTime(User $user, string $pin, string $pinConfirmation): void
    {
        if (filled($user->pin_hash)) {
            throw ValidationException::withMessages([
                'pin' => ['A PIN is already set. Use change PIN instead.'],
            ]);
        }

        $this->validateNewPin($pin, $pinConfirmation);

        $user->forceFill([
            'pin_hash' => $this->normalizePinDigits($pin),
            'pin_set_at' => now(),
            'pin_failed_attempts' => 0,
            'pin_locked_at' => null,
        ])->save();

        $this->audit->logAuth(action: 'auth.pin_set', actor: $user);
    }

    public function changePin(User $user, ?string $currentPin, ?string $currentPassword, string $newPin, string $newPinConfirmation): void
    {
        if (! filled($user->pin_hash)) {
            throw ValidationException::withMessages([
                'pin' => ['No PIN is set.'],
            ]);
        }

        $currentPinNorm = $currentPin !== null && $currentPin !== '' ? $this->normalizePinDigits($currentPin) : '';
        $currentPasswordNorm = $currentPassword !== null ? trim($currentPassword) : '';

        if ($currentPinNorm !== '') {
            $this->credentialAttempts->assertPinNotLocked($user);
            if (! Hash::check($currentPinNorm, $user->pin_hash)) {
                $this->credentialAttempts->recordPinFailure($user);
            }
            $this->credentialAttempts->clearPinFailures($user);
        } elseif ($currentPasswordNorm !== '') {
            $this->credentialAttempts->assertPasswordNotLocked($user);
            if (! $user->password || ! Hash::check($currentPasswordNorm, $user->password)) {
                $this->credentialAttempts->recordPasswordFailure($user);
            }
            $this->credentialAttempts->clearPasswordFailures($user);
        } else {
            throw ValidationException::withMessages([
                'current_pin' => ['Enter your current PIN or account password.'],
            ]);
        }

        $this->validateNewPin($newPin, $newPinConfirmation);

        $user->forceFill([
            'pin_hash' => $this->normalizePinDigits($newPin),
            'pin_set_at' => now(),
            'pin_failed_attempts' => 0,
            'pin_locked_at' => null,
        ])->save();

        $this->audit->logAuth(action: 'auth.pin_changed', actor: $user);
    }

    /**
     * Confirms PIN or password while the API session (Sanctum token) is valid — app unlock layer.
     *
     * @throws ValidationException|HttpResponseException
     */
    public function verifyUnlock(User $user, ?string $pin, ?string $password): void
    {
        $hasPin = filled($user->pin_hash);
        $hasPassword = filled($user->password);

        if (! $hasPin && ! $hasPassword) {
            throw ValidationException::withMessages([
                'pin' => ['Unlock is not available for this account. Set a PIN or password first.'],
            ]);
        }

        $pinNorm = $pin !== null && $pin !== '' ? $this->normalizePinDigits($pin) : '';
        $passwordNorm = $password !== null && $password !== '' ? $password : '';

        if ($pinNorm !== '') {
            if (! $hasPin) {
                throw ValidationException::withMessages([
                    'pin' => ['No PIN is set for this account.'],
                ]);
            }
            $this->credentialAttempts->assertPinNotLocked($user);
            if (! Hash::check($pinNorm, $user->pin_hash)) {
                $this->credentialAttempts->recordPinFailure($user);
            }
            $this->credentialAttempts->clearPinFailures($user);
            $this->reEngagement->recordActivity($user);
            $this->audit->logAuth(action: 'auth.unlock', actor: $user);

            return;
        }

        if ($passwordNorm !== '') {
            if (! $hasPassword) {
                throw ValidationException::withMessages([
                    'password' => ['No password is set for this account.'],
                ]);
            }
            $this->credentialAttempts->assertPasswordNotLocked($user);
            if (! Hash::check($passwordNorm, $user->password)) {
                $this->credentialAttempts->recordPasswordFailure($user);
            }
            $this->credentialAttempts->clearPasswordFailures($user);
            $this->reEngagement->recordActivity($user);
            $this->audit->logAuth(action: 'auth.unlock', actor: $user);

            return;
        }

        throw ValidationException::withMessages([
            'pin' => ['Enter your PIN or password.'],
        ]);
    }

    public function updatePinPreferences(User $user, bool $requireForSensitiveActions): void
    {
        $user->forceFill([
            'require_pin_for_sensitive_actions' => $requireForSensitiveActions,
        ])->save();

        $this->audit->logAuth(
            action: 'auth.pin_preferences_updated',
            actor: $user,
            metadata: ['require_pin_for_sensitive_actions' => $requireForSensitiveActions],
        );
    }

    /**
     * @return array{user: User, token: string, token_type: string, token_expires_at: string}
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword, string $newPasswordConfirmation): array
    {
        if (! $user->password) {
            throw ValidationException::withMessages([
                'password' => ['No password is set for this account.'],
            ]);
        }
        $this->credentialAttempts->assertPasswordNotLocked($user);
        if (! Hash::check($currentPassword, $user->password)) {
            $this->credentialAttempts->recordPasswordFailure($user);
        }
        if ($newPassword !== $newPasswordConfirmation) {
            throw ValidationException::withMessages([
                'password_confirmation' => ['Confirmation does not match.'],
            ]);
        }
        if (strlen($newPassword) < 8) {
            throw ValidationException::withMessages([
                'password' => ['Password must be at least 8 characters.'],
            ]);
        }

        $user->forceFill(['password' => $newPassword])->save();
        $this->credentialAttempts->clearPasswordFailures($user);
        $user->tokens()->delete();
        $this->trustedDevices->revokeAllForUser($user, 'password_change');

        return $this->issueToken($user->fresh());
    }

    /**
     * @return array{user: User, token: string, token_type: string, token_expires_at: string, registration_required?: bool}
     */
    private function issueToken(User $user): array
    {
        ActiveUserGuard::ensureCanAuthenticate($user);

        $days = max(1, (int) config('sanctum.token_ttl_days', 90));
        $expiresAt = now()->addDays($days);
        $plainTextToken = $user->createToken('api', ['*'], $expiresAt)->plainTextToken;

        return [
            'user' => $user->load('artisanProfile'),
            'token' => $plainTextToken,
            'token_type' => 'Bearer',
            'token_expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    private function validateNewPin(string $pin, string $pinConfirmation): void
    {
        $p = $this->normalizePinDigits($pin);
        $c = $this->normalizePinDigits($pinConfirmation);
        if (strlen($p) !== 4) {
            throw ValidationException::withMessages([
                'pin' => ['PIN must be exactly 4 digits.'],
            ]);
        }
        if ($p !== $c) {
            throw ValidationException::withMessages([
                'pin_confirmation' => ['PIN confirmation does not match.'],
            ]);
        }
    }

    private function normalizePinDigits(string $pin): string
    {
        return preg_replace('/\D/', '', $pin) ?? '';
    }

    /**
     * Prefers verified email; falls back to SMS. Pass `$channel = 'sms'` to force phone.
     *
     * @return array{channel: 'email'|'sms', destination_masked: string, sent: bool}
     */
    private function deliverResetOtp(
        User $user,
        string $plain,
        string $smsBody,
        string $purpose,
        ?string $channel,
        Mailable $mail,
        string $logLabel,
    ): array {
        $phone = NigerianPhoneNormalizer::normalize((string) $user->phone);
        $resolvedChannel = $this->otp->resolvePreferredOtpChannel($user, $channel);
        $sent = false;

        if ($resolvedChannel === 'email') {
            $email = strtolower(trim((string) $user->email));
            try {
                Mail::to($email)->send($mail);
                $sent = true;
            } catch (\Throwable $e) {
                Log::warning("{$logLabel} OTP email failed; falling back to SMS", [
                    'phone' => $this->maskPhone($phone),
                    'email' => $this->otp->maskDestinationEmail($email),
                    'error' => $e->getMessage(),
                ]);
                $resolvedChannel = 'sms';
            }
        }

        if ($resolvedChannel === 'sms') {
            if ($this->shouldSendSms()) {
                try {
                    $this->sms->sendMessage(new SmsMessageContext($phone, $smsBody));
                    $sent = true;
                } catch (\Throwable $e) {
                    Log::warning("{$logLabel} SMS failed", [
                        'phone' => $this->maskPhone($phone),
                        'error' => $e->getMessage(),
                    ]);
                    if (app()->environment('production')) {
                        throw new RuntimeException('Could not send reset SMS. Try again shortly.');
                    }
                    $sent = true;
                }
            } else {
                Log::info("{$logLabel} SMS skipped (SMS provider not configured)", [
                    'phone' => $this->maskPhone($phone),
                    'code' => $plain,
                    'purpose' => $purpose,
                    'provider' => SmsConfig::defaultProvider(),
                    'environment' => app()->environment(),
                ]);
                $sent = true;
            }
        }

        return [
            'channel' => $resolvedChannel,
            'destination_masked' => $resolvedChannel === 'email'
                ? $this->otp->maskDestinationEmail(strtolower(trim((string) $user->email)))
                : $this->otp->maskDestinationPhone($phone),
            'sent' => $sent,
        ];
    }

    private function shouldSendSms(): bool
    {
        return SmsConfig::isConfigured();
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

    /** Public / marketplace display name: first + last only (middle stored separately). */
    public static function composeDisplayName(string $first, string $last): string
    {
        $f = trim($first);
        $l = trim($last);
        if ($f !== '' && $l !== '') {
            return $f.' '.$l;
        }

        return $f !== '' ? $f : $l;
    }

    private function maskPhone(string $e164): string
    {
        if (strlen($e164) <= 4) {
            return '****';
        }

        return substr($e164, 0, 4).'…'.substr($e164, -2);
    }

    private function makeUniqueUsername(string $name): string
    {
        $base = Str::slug(Str::limit(trim($name), 24, ''), '_');
        if ($base === '') {
            $base = 'user';
        }
        $candidate = $base;
        $n = 0;
        while (User::query()->where('username', $candidate)->exists()) {
            $n++;
            $candidate = $base.'_'.$n;
        }

        return substr($candidate, 0, 64);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function deviceContextFromArray(array $data): DeviceContext
    {
        $deviceId = isset($data['device_id']) && is_string($data['device_id']) && trim($data['device_id']) !== ''
            ? trim($data['device_id'])
            : null;
        $platform = isset($data['platform']) && is_string($data['platform']) && trim($data['platform']) !== ''
            ? trim($data['platform'])
            : null;
        $deviceName = isset($data['device_name']) && is_string($data['device_name']) && trim($data['device_name']) !== ''
            ? mb_substr(trim($data['device_name']), 0, 120)
            : null;
        $appVersion = isset($data['app_version']) && is_string($data['app_version']) && trim($data['app_version']) !== ''
            ? mb_substr(trim($data['app_version']), 0, 32)
            : null;

        return new DeviceContext($deviceId, $platform, $deviceName, $appVersion);
    }
}
