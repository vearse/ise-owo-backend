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

    public function validateCredentials(string $email, string $password): ?Admin
    {
        $normalizedEmail = strtolower(trim($email));
        if ($normalizedEmail === '') {
            return null;
        }

        $authenticated = $this->guard()->validate([
            'email' => $normalizedEmail,
            'password' => $password,
        ]);

        if (! $authenticated) {
            return null;
        }

        $admin = Admin::query()->where('email', $normalizedEmail)->first();
        if (! ($admin instanceof Admin) || ! $admin->is_active) {
            return null;
        }

        return $admin;
    }

    public function finalizeLogin(Admin $admin, bool $remember): void
    {
        $this->guard()->login($admin, $remember);

        $admin->forceFill(['last_login_at' => now()])->saveQuietly();

        $this->audit->logAuth(
            action: 'admin.login',
            actor: $admin,
        );
    }

    public function loginAndTouch(string $email, string $password, bool $remember): bool
    {
        $admin = $this->validateCredentials($email, $password);
        if (! ($admin instanceof Admin)) {
            return false;
        }

        $this->finalizeLogin($admin, $remember);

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
