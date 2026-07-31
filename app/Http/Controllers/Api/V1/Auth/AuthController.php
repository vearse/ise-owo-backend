<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\StrongPassword;
use App\Services\Auth\AuthService;
use App\Support\ApiUserFormatter;
use App\Support\Auth\AuthVerificationBypass;
use App\Support\Auth\DeviceContext;
use App\Support\Auth\DeviceRequestParser;
use App\Support\PhoneValidation;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function __construct(
        private AuthService $auth,
    ) {}

    public function requestOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => ['required', 'string', PhoneValidation::mobileInternational()],
        ], PhoneValidation::attributeMessages());
        try {
            $canonicalPhone = $this->auth->requestOtp($request->string('phone')->toString());
            
        } catch (RuntimeException $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }

            return response()->error(
                $e->getMessage(),
                Response::HTTP_SERVICE_UNAVAILABLE
            );
        }

        return response()->success([
            'phone' => $canonicalPhone,
        ], 'OTP sent.');
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => ['required', 'string', PhoneValidation::mobileInternational()],
            'code' => ['required', 'string'],
        ]);

        $code = preg_replace('/[^0-9]/', '', $request->string('code')->toString()) ?? '';
        if (strlen($code) !== 6) {
            throw ValidationException::withMessages([
                'code' => ['Enter a valid 6-digit code.'],
            ]);
        }

        $result = $this->auth->verifyOtp(
            $request->string('phone')->toString(),
            $code,
        );

        if (($result['registration_required'] ?? false) === true) {
            return response()->success([
                'registration_required' => true,
                'phone' => $result['phone'],
            ], 'Phone verified. Complete registration.');
        }

        /** @var User $user */
        $user = $result['user'];

        return response()->success([
            'registration_required' => false,
            'access_token' => $result['token'],
            'token_type' => $result['token_type'],
            'token_expires_at' => $result['token_expires_at'] ?? null,
            'user' => ApiUserFormatter::toArray($user),
        ], 'Logged in.');
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'middle_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', PhoneValidation::mobileInternational()],
            'otp' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', new StrongPassword],
            'email' => ['nullable', 'email'],
            'user_type' => ['nullable', 'in:user,artisan'],
            'referral_code' => ['nullable', 'string', 'max:16'],
            'state_id' => ['nullable', 'integer', 'exists:states,id'],
            'lga_id' => [
                Rule::requiredIf(static fn () => $request->input('user_type') === 'artisan'),
                'nullable',
                'integer',
                'exists:lgas,id',
            ],
            'street_address' => [
                Rule::requiredIf(static fn () => $request->input('user_type') === 'artisan'),
                'nullable',
                'string',
                'min:10',
                'max:500',
            ],
            'brand_name' => ['nullable', 'string', 'max:120'],
            'device_id' => ['nullable', 'string', 'max:128'],
            'platform' => ['nullable', 'string', 'max:16'],
            'device_name' => ['nullable', 'string', 'max:120'],
            'app_version' => ['nullable', 'string', 'max:32'],
        ]);

        $otp = preg_replace('/[^0-9]/', '', (string) ($data['otp'] ?? '')) ?? '';
        if (strlen($otp) !== 6) {
            throw ValidationException::withMessages([
                'otp' => ['Enter a valid 6-digit code.'],
            ]);
        }
        $data['otp'] = $otp;

        $result = $this->auth->register($data);
        /** @var User $user */
        $user = $result['user'];

        return response()->created([
            'access_token' => $result['token'],
            'token_type' => $result['token_type'],
            'token_expires_at' => $result['token_expires_at'] ?? null,
            'user' => ApiUserFormatter::toArray($user),
        ], 'Registration successful.');
    }

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => ['required', 'string', PhoneValidation::mobileInternational()],
            'password' => ['required', 'string'],
            'device_id' => ['nullable', 'string', 'max:128'],
            'platform' => ['nullable', 'string', 'max:16'],
            'device_name' => ['nullable', 'string', 'max:120'],
            'app_version' => ['nullable', 'string', 'max:32'],
        ]);

        $device = DeviceRequestParser::fromRequest($request);
        $this->assertDeviceIdIfRequired($device, $request->string('phone')->toString());

        $result = $this->auth->login(
            $request->string('phone')->toString(),
            $request->string('password')->toString(),
            $device,
        );

        if (($result['otp_required'] ?? false) === true) {
            return response()->success([
                'otp_required' => true,
                'login_session_token' => $result['login_session_token'],
                'phone' => $result['phone'],
                'otp_channel' => $result['otp_channel'] ?? 'sms',
                'otp_destination_masked' => $result['otp_destination_masked'] ?? $result['phone'],
            ], 'Verification code sent.');
        }

        /** @var User $user */
        $user = $result['user'];

        return response()->success([
            'otp_required' => false,
            'access_token' => $result['token'],
            'token_type' => $result['token_type'],
            'token_expires_at' => $result['token_expires_at'] ?? null,
            'user' => ApiUserFormatter::toArray($user),
        ], 'Logged in.');
    }

    public function verifyLoginOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => ['required', 'string', PhoneValidation::mobileInternational()],
            'code' => ['required', 'string'],
            'login_session_token' => ['required', 'string', 'uuid'],
            'remember_device' => ['sometimes', 'boolean'],
            'device_id' => ['nullable', 'string', 'max:128'],
            'platform' => ['nullable', 'string', 'max:16'],
            'device_name' => ['nullable', 'string', 'max:120'],
            'app_version' => ['nullable', 'string', 'max:32'],
        ]);

        $code = preg_replace('/[^0-9]/', '', $request->string('code')->toString()) ?? '';
        if (strlen($code) !== 6) {
            throw ValidationException::withMessages([
                'code' => ['Enter a valid 6-digit code.'],
            ]);
        }

        $device = DeviceRequestParser::fromRequest($request);

        try {
            $result = $this->auth->verifyLoginOtp(
                $request->string('phone')->toString(),
                $code,
                $request->string('login_session_token')->toString(),
                $request->boolean('remember_device'),
                $device,
            );
        } catch (RuntimeException $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }

            return response()->error(
                $e->getMessage(),
                Response::HTTP_SERVICE_UNAVAILABLE
            );
        }

        /** @var User $user */
        $user = $result['user'];

        return response()->success([
            'access_token' => $result['token'],
            'token_type' => $result['token_type'],
            'token_expires_at' => $result['token_expires_at'] ?? null,
            'user' => ApiUserFormatter::toArray($user),
        ], 'Logged in.');
    }

    public function resendLoginOtp(Request $request): JsonResponse
    {
        $request->validate([
            'login_session_token' => ['required', 'string', 'uuid'],
            'channel' => ['nullable', 'string', 'in:email,sms'],
        ]);

        try {
            $delivery = $this->auth->resendLoginOtp(
                $request->string('login_session_token')->toString(),
                $request->filled('channel') ? $request->string('channel')->toString() : null,
            );
        } catch (RuntimeException $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }

            return response()->error(
                $e->getMessage(),
                Response::HTTP_SERVICE_UNAVAILABLE
            );
        }

        return response()->success([
            'phone' => $delivery['phone'],
            'otp_channel' => $delivery['otp_channel'],
            'otp_destination_masked' => $delivery['otp_destination_masked'],
        ], 'Verification code sent.');
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => ['required', 'string', PhoneValidation::mobileInternational()],
            'channel' => ['nullable', 'string', 'in:email,sms'],
        ]);
        try {
            $delivery = $this->auth->forgotPassword(
                $request->string('phone')->toString(),
                $request->filled('channel') ? $request->string('channel')->toString() : null,
            );
        } catch (RuntimeException $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }

            return response()->error(
                $e->getMessage(),
                Response::HTTP_SERVICE_UNAVAILABLE
            );
        }

        return response()->success([
            'phone' => $delivery['phone'],
            'otp_channel' => $delivery['otp_channel'],
            'otp_destination_masked' => $delivery['otp_destination_masked'],
        ], 'If the phone exists, a reset code was sent.');
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => ['required', 'string', PhoneValidation::mobileInternational()],
            'code' => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'confirmed', new StrongPassword],
        ]);
        $this->auth->resetPassword(
            $request->string('phone')->toString(),
            $request->string('code')->toString(),
            $request->string('password')->toString(),
        );

        return response()->success(null, 'Password updated.');
    }

    public function forgotPin(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => ['required', 'string', PhoneValidation::mobileInternational()],
            'channel' => ['nullable', 'string', 'in:email,sms'],
        ]);
        try {
            $delivery = $this->auth->forgotPin(
                $request->string('phone')->toString(),
                $request->filled('channel') ? $request->string('channel')->toString() : null,
            );
        } catch (RuntimeException $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }

            return response()->error(
                $e->getMessage(),
                Response::HTTP_SERVICE_UNAVAILABLE
            );
        }

        return response()->success([
            'phone' => $delivery['phone'],
            'otp_channel' => $delivery['otp_channel'],
            'otp_destination_masked' => $delivery['otp_destination_masked'],
        ], 'If the phone exists, a PIN reset code was sent.');
    }

    public function resetPin(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => ['required', 'string', PhoneValidation::mobileInternational()],
            'code' => ['required', 'string', 'size:6'],
            'pin' => ['required', 'string'],
            'pin_confirmation' => ['required', 'string'],
        ]);
        $this->auth->resetPin(
            $request->string('phone')->toString(),
            $request->string('code')->toString(),
            $request->string('pin')->toString(),
            $request->string('pin_confirmation')->toString(),
        );

        return response()->success(null, 'PIN updated.');
    }

    public function logout(Request $request): JsonResponse
    {
        $data = $request->validate([
            'expo_push_token' => ['nullable', 'string', 'max:512'],
        ]);

        $user = $request->user();
        if ($user) {
            $this->auth->logout($user, $data['expo_push_token'] ?? null);
        }

        return response()->success(null, 'Logged out.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->unauthorized();
        }

        return response()->success(ApiUserFormatter::toArray($user->load(['artisanProfile', 'kyc'])));
    }

    public function setPin(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->unauthorized();
        }

        $data = $request->validate([
            'pin' => ['required', 'string'],
            'pin_confirmation' => ['required', 'string'],
        ]);

        $this->auth->setPinFirstTime($user, $data['pin'], $data['pin_confirmation']);

        return response()->success(
            ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])),
            'PIN set.'
        );
    }

    public function changePin(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->unauthorized();
        }

        $data = $request->validate([
            'current_pin' => ['nullable', 'string'],
            'current_password' => ['nullable', 'string'],
            'pin' => ['required', 'string'],
            'pin_confirmation' => ['required', 'string'],
        ]);

        $currentPin = $data['current_pin'] ?? null;
        $currentPassword = $data['current_password'] ?? null;
        if (($currentPin === null || $currentPin === '') && ($currentPassword === null || $currentPassword === '')) {
            throw ValidationException::withMessages([
                'current_pin' => ['Enter your current PIN or account password.'],
            ]);
        }

        $this->auth->changePin(
            $user,
            $currentPin,
            $currentPassword,
            $data['pin'],
            $data['pin_confirmation'],
        );

        return response()->success(
            ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])),
            'PIN updated.'
        );
    }

    public function unlock(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->unauthorized();
        }

        $data = $request->validate([
            'pin' => ['nullable', 'string'],
            'password' => ['nullable', 'string'],
        ]);

        $pin = $data['pin'] ?? null;
        $password = $data['password'] ?? null;
        if (($pin === null || $pin === '') && ($password === null || $password === '')) {
            throw ValidationException::withMessages([
                'pin' => ['Enter your PIN or password.'],
            ]);
        }

        $this->auth->verifyUnlock($user, $pin, $password);

        return response()->success(null, 'Unlocked.');
    }

    public function patchPinPreferences(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->unauthorized();
        }

        $data = $request->validate([
            'require_pin_for_sensitive_actions' => ['required', 'boolean'],
        ]);

        $this->auth->updatePinPreferences($user, (bool) $data['require_pin_for_sensitive_actions']);

        return response()->success(
            ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])),
            'Preferences updated.'
        );
    }

    private function assertDeviceIdIfRequired(DeviceContext $device, ?string $phone = null): void
    {
        if (! config('trusted_devices.require_device_id', false)) {
            return;
        }

        if ($phone !== null && AuthVerificationBypass::phoneIsBypass($phone)) {
            return;
        }

        if (! $device->hasDeviceId()) {
            throw ValidationException::withMessages([
                'device_id' => ['Device identifier is required. Please update the app.'],
            ]);
        }
    }
}
