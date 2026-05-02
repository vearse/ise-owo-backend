<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Hidden(['password', 'remember_token'])]
class Admin extends Authenticatable
{
    use HasRoles, Notifiable;

    protected ?string $guard_name = 'admin';

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'last_login_at',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function isSuspended(): bool
    {
        return ! $this->is_active;
    }

    /** @deprecated Use suspended flag via is_active; kept for readability with domain language */
    public function isActiveAccount(): bool
    {
        return $this->is_active;
    }

    /** @internal Single display role naming for panel header */
    public function primaryRoleName(): ?string
    {
        $role = $this->roles()->orderBy('id')->first();

        return $role?->name;
    }

    /** @internal Share array of permission strings for SPA */
    public function permissionNamesList(): array
    {
        return $this->getAllPermissions()->pluck('name')->unique()->sort()->values()->all();
    }
}
