<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminLoginRequest;
use App\Services\Admin\AdminAuthService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class AdminLoginController extends Controller
{
    public function __construct(
        private AdminAuthService $authService,
    ) {}

    public function create(): Response
    {
        return Inertia::render('Admin/Auth/Login');
    }

    public function store(AdminLoginRequest $request): RedirectResponse
    {
        $ok = $this->authService->loginAndTouch(
            $request->string('email')->toString(),
            $request->string('password')->toString(),
            $request->boolean('remember'),
        );

        if (! $ok) {
            return redirect()->route('admin.login')->withErrors([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        return redirect()->intended(route('admin.dashboard'));
    }
}
