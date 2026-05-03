<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\AuthService;
use App\Support\ApiUserFormatter;
use App\Support\PhoneValidation;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
        ]);
        try {
            $this->auth->requestOtp($request->string('phone')->toString());
        } catch (RuntimeException $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }
            return response()->error(
                $e->getMessage(),
                Response::HTTP_SERVICE_UNAVAILABLE
            );
        }

        return response()->success(null, 'OTP sent.');
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => ['required', 'string', PhoneValidation::mobileInternational()],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $result = $this->auth->verifyOtp(
            $request->string('phone')->toString(),
            $request->string('code')->toString(),
        );

        if (($result['registration_required'] ?? false) === true) {
            return response()->success([
                'registration_required' => true,
                'phone' => $result['phone'],
            ], 'Phone verified. Complete registration.');
        }

        /** @var \App\Models\User $user */
        $user = $result['user'];

        return response()->success([
            'registration_required' => false,
            'access_token' => $result['token'],
            'token_type' => $result['token_type'],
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
            'otp' => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'email' => ['nullable', 'email'],
            'user_type' => ['nullable', 'in:user,artisan'],
            'referral_code' => ['nullable', 'string', 'max:16'],
        ]);

        $result = $this->auth->register($data);
        /** @var \App\Models\User $user */
        $user = $result['user'];

        return response()->created([
            'access_token' => $result['token'],
            'token_type' => $result['token_type'],
            'user' => ApiUserFormatter::toArray($user),
        ], 'Registration successful.');
    }

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => ['required', 'string', PhoneValidation::mobileInternational()],
            'password' => ['required', 'string'],
        ]);

        $result = $this->auth->login(
            $request->string('phone')->toString(),
            $request->string('password')->toString(),
        );
        /** @var \App\Models\User $user */
        $user = $result['user'];

        return response()->success([
            'access_token' => $result['token'],
            'token_type' => $result['token_type'],
            'user' => ApiUserFormatter::toArray($user),
        ], 'Logged in.');
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => ['required', 'string', PhoneValidation::mobileInternational()],
        ]);
        try {
            $this->auth->forgotPassword($request->string('phone')->toString());
        } catch (RuntimeException $e) {
            if ($e instanceof HttpResponseException) {
                throw $e;
            }
            return response()->error(
                $e->getMessage(),
                Response::HTTP_SERVICE_UNAVAILABLE
            );
        }

        return response()->success(null, 'If the phone exists, a reset code was sent.');
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => ['required', 'string', PhoneValidation::mobileInternational()],
            'code' => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $this->auth->resetPassword(
            $request->string('phone')->toString(),
            $request->string('code')->toString(),
            $request->string('password')->toString(),
        );

        return response()->success(null, 'Password updated.');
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

        return response()->success(ApiUserFormatter::toArray($user->load('artisanProfile')));
    }
}
