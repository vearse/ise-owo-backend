<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\AdminAssignableRole;
use App\Models\Admin;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AdminAccountService
{
    public function __construct(
        private AuditService $audit,
    ) {}

    public function create(string $name, string $email, string $password, AdminAssignableRole $role): Admin
    {
        return DB::transaction(function () use ($name, $email, $password, $role): Admin {
            $admin = Admin::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $admin->syncRoles([$role->value]);

            $actor = $this->auditActor();
            if ($actor instanceof Admin) {
                $this->audit->log(
                    action: 'admin.account.created',
                    auditable: $admin,
                    actor: $actor,
                    metadata: ['role' => $role->value],
                );
            }

            return $admin->fresh(['roles']);
        });
    }

    /**
     * @param  array{name:string, email:string, password?:string|null, is_active?:bool, role?:string|null}  $validated
     */
    public function update(Admin $actor, Admin $target, array $validated): Admin
    {
        if ($target->id === $actor->id && array_key_exists('is_active', $validated) && ! $validated['is_active']) {
            throw ValidationException::withMessages([
                'is_active' => ['You cannot deactivate your own account.'],
            ]);
        }

        return DB::transaction(function () use ($actor, $target, $validated): Admin {
            if (
                array_key_exists('is_active', $validated)
                && ! $validated['is_active']
                && $target->hasRole('super_admin')
            ) {
                $this->assertAnotherActiveSuperAdminExists(excludingId: $target->id);
            }

            $payload = [
                'name' => $validated['name'],
                'email' => $validated['email'],
            ];

            if (! empty($validated['password'])) {
                $payload['password'] = $validated['password'];
            }

            if (array_key_exists('is_active', $validated)) {
                $payload['is_active'] = (bool) $validated['is_active'];
            }

            $target->fill($payload)->save();

            if (! $target->hasRole('super_admin') && isset($validated['role']) && $validated['role'] !== null && $validated['role'] !== '') {
                $role = AdminAssignableRole::from($validated['role']);
                $target->syncRoles([$role->value]);
            }

            $this->audit->log(
                action: 'admin.account.updated',
                auditable: $target,
                actor: $actor,
                metadata: array_filter([
                    'role' => $validated['role'] ?? null,
                    'is_active' => $validated['is_active'] ?? null,
                ], fn ($v) => $v !== null),
            );

            return $target->fresh(['roles']);
        });
    }

    public function suspend(Admin $actor, Admin $target): void
    {
        if ($actor->id === $target->id) {
            throw ValidationException::withMessages([
                'admin' => ['You cannot deactivate your own account.'],
            ]);
        }

        if ($target->hasRole('super_admin') && $target->is_active) {
            $this->assertAnotherActiveSuperAdminExists(excludingId: $target->id);
        }

        $target->forceFill(['is_active' => false])->save();

        $this->audit->log(
            action: 'admin.account.suspended',
            auditable: $target,
            actor: $actor,
        );
    }

    private function auditActor(): ?Admin
    {
        $user = request()->user('admin');

        return $user instanceof Admin ? $user : null;
    }

    private function assertAnotherActiveSuperAdminExists(int $excludingId): void
    {
        $count = Admin::query()
            ->where('is_active', true)
            ->whereKeyNot($excludingId)
            ->role('super_admin')
            ->count();

        if ($count === 0) {
            throw ValidationException::withMessages([
                'admin' => ['At least one active super admin must remain.'],
            ]);
        }
    }
}
