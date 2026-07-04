<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Admin;
use App\Services\Audit\AuditService;
use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Auth\StatefulGuard;

final class AdminAuthService
{
    public function __construct(
        private AuthManager $auth,
        private AuditService $audit,
    ) {}

    private function guard(): StatefulGuard
    {
        /** @var StatefulGuard */
        return $this->auth->guard('admin');
    }

    /** @internal */
    public function current(): ?Admin
    {
        $user = $this->guard()->user();

        return $user instanceof Admin ? $user : null;
    }

    public function loginAndTouch(string $email, string $password, bool $remember): bool
    {
        $authenticated = $this->guard()->attempt(
            ['email' => strtolower($email), 'password' => $password],
            $remember,
        );

        if (! $authenticated) {
            return false;
        }

        $admin = $this->guard()->user();
        if (! ($admin instanceof Admin) || ! $admin->is_active) {
            $this->guard()->logout();

            return false;
        }

        $admin->forceFill(['last_login_at' => now()])->saveQuietly();

        $this->audit->logAuth(
            action: 'admin.login',
            actor: $admin,
        );

        return true;
    }

    public function logout(): void
    {
        $admin = $this->current();
        if ($admin instanceof Admin) {
            $this->audit->logAuth(action: 'admin.logout', actor: $admin);
        }

        $this->guard()->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
    }
}
