<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminVerifyLoginOtpRequest;
use App\Models\Admin;
use App\Services\Admin\AdminAuthService;
use App\Services\Admin\AdminLoginOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class AdminLoginOtpController extends Controller
{
    public function __construct(
        private AdminAuthService $authService,
        private AdminLoginOtpService $otpService,
    ) {}

    public function verify(AdminVerifyLoginOtpRequest $request): RedirectResponse
    {
        $pending = $this->otpService->pendingChallenge($request);
        if ($pending === null) {
            return redirect()->route('admin.login')->withErrors([
                'otp' => 'Sign-in session expired. Enter your email and password again.',
            ]);
        }

        $admin = Admin::query()->find($pending['admin_id']);
        if (! ($admin instanceof Admin) || ! $admin->is_active) {
            $this->otpService->clearChallenge($request);

            return redirect()->route('admin.login')->withErrors([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        try {
            $this->otpService->verify($admin, $request->string('otp')->toString());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->route('admin.login')->withErrors($e->errors());
        }

        $this->authService->finalizeLogin($admin, $pending['remember']);
        $this->otpService->clearChallenge($request);

        $response = redirect()->intended(route('admin.dashboard'));
        if ($pending['remember_device']) {
            return $response->withCookie($this->otpService->trustDeviceCookie($admin));
        }

        return $response;
    }

    public function resend(Request $request): RedirectResponse
    {
        $pending = $this->otpService->pendingChallenge($request);
        if ($pending === null) {
            return redirect()->route('admin.login')->withErrors([
                'otp' => 'Sign-in session expired. Enter your email and password again.',
            ]);
        }

        $admin = Admin::query()->find($pending['admin_id']);
        if (! ($admin instanceof Admin) || ! $admin->is_active) {
            $this->otpService->clearChallenge($request);

            return redirect()->route('admin.login')->withErrors([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        try {
            $this->otpService->send($admin);
        } catch (\Throwable) {
            return redirect()->route('admin.login')->withErrors([
                'otp' => 'Could not resend the sign-in code. Try again shortly.',
            ]);
        }

        return redirect()->route('admin.login')->with('success', 'A new sign-in code was sent to your email.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $this->otpService->clearChallenge($request);

        return redirect()->route('admin.login');
    }
}
