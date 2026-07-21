<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminLoginRequest;
use App\Services\Admin\AdminAuthService;
use App\Services\Admin\AdminLoginOtpService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class AdminLoginController extends Controller
{
    public function __construct(
        private AdminAuthService $authService,
        private AdminLoginOtpService $otpService,
    ) {}

    public function create(): Response
    {
        $pending = $this->otpService->pendingChallenge(request());

        return Inertia::render('Admin/Auth/Login', [
            'otpRequired' => $this->otpService->isRequired(),
            'otpPending' => $pending !== null,
            'maskedEmail' => $pending !== null ? $this->otpService->maskEmail($pending['email']) : null,
        ]);
    }

    public function store(AdminLoginRequest $request): RedirectResponse
    {
        $email = $request->string('email')->toString();
        $password = $request->string('password')->toString();
        $remember = $request->boolean('remember');
        $rememberDevice = $request->boolean('remember_device');

        $admin = $this->authService->validateCredentials($email, $password);
        if ($admin === null) {
            return redirect()->route('admin.login')->withErrors([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        if ($this->otpService->isRequired() && ! $this->otpService->isTrustedDevice($request, $admin)) {
            $this->otpService->beginChallenge($request, $admin, $remember, $rememberDevice);

            try {
                $this->otpService->send($admin);
            } catch (\Throwable) {
                $this->otpService->clearChallenge($request);

                return redirect()->route('admin.login')->withErrors([
                    'email' => 'Could not send the sign-in code. Try again shortly.',
                ]);
            }

            return redirect()->route('admin.login');
        }

        $this->authService->finalizeLogin($admin, $remember);

        return redirect()->intended(route('admin.dashboard'));
    }
}
