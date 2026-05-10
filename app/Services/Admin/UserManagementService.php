<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\UserType;
use App\Models\Admin;
use App\Models\Job;
use App\Models\User;
use App\Support\ApiUserFormatter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class UserManagementService
{
    public function paginatedUsers(int $perPage = 15, ?string $search = null, ?string $status = null, ?UserType $userType = null, ?int $stateId = null, ?string $dateFrom = null, ?string $dateTo = null): LengthAwarePaginator
    {
        $query = User::query()
            ->with(['locations' => fn ($q) => $q->where('is_default', true)])
            ->with(['locations.state', 'locations.lga', 'artisanProfile']);

        if ($search !== null && $search !== '') {
            $term = trim($search);
            $escaped = sprintf('%%%s%%', addcslashes($term, '\\%_'));
            $query->where(static function ($q) use ($escaped): void {
                $q->whereRaw('LOWER(name) LIKE LOWER(?)', [$escaped])
                    ->orWhereRaw('username LIKE ?', [$escaped])
                    ->orWhere('phone', 'like', $escaped)
                    ->orWhereRaw('LOWER(email) LIKE LOWER(?)', [$escaped]);
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'suspended') {
            $query->where('is_active', false);
        }

        if ($userType instanceof UserType) {
            $query->where('user_type', $userType->value);
        }

        if ($stateId !== null) {
            $query->whereHas('locations', static fn ($lq) => $lq->where('state_id', $stateId)->where('is_default', true));
        }

        if ($dateFrom !== null) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo !== null) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        return $query->orderByDesc('id')->paginate($perPage)->withQueryString();
    }

    /**
     * @param LengthAwarePaginator<int, User> $paginator
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function decorateUsersPaginator(LengthAwarePaginator $paginator): LengthAwarePaginator
    {
        return $paginator->through(function (User $user): array {
            $locations = $user->relationLoaded('locations') ? $user->locations : collect();
            $loc = $locations->first(fn ($l) => (bool) $l->is_default) ?? $locations->first();

            $locBits = [];
            if ($loc) {
                if ($loc->relationLoaded('lga') && $loc->lga?->name) {
                    $locBits[] = $loc->lga->name;
                }
                if ($loc->relationLoaded('state') && $loc->state?->name) {
                    $locBits[] = $loc->state->name;
                }
            }
            $locLabel = $locBits !== [] ? implode(', ', $locBits) : null;

            return [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'username' => $user->username,
                'user_type' => $user->user_type instanceof UserType ? $user->user_type->value : (string) $user->user_type,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at?->toIso8601String() ?? '',
                'locations' => $locations->map(static function ($l): array {
                    return [
                        'is_default' => (bool) $l->is_default,
                        'state' => $l->relationLoaded('state') ? ['name' => $l->state?->name] : null,
                        'lga' => $l->relationLoaded('lga') ? ['name' => $l->lga?->name] : null,
                    ];
                })->values()->all(),
                'avatar_url' => ApiUserFormatter::publicAvatarUrl($user->avatar),
                'primary_label' => $user->name,
                'secondary_line' => trim(($user->phone ?? '—').' · '.($locLabel ?? '—')),
                'status' => $user->is_active ? 'active' : 'suspended',
                'status_label' => $user->is_active ? 'Active' : 'Suspended',
            ];
        });
    }

    public function userForDetail(User $user): User
    {
        return User::query()
            ->with(['locations.country', 'locations.state', 'locations.lga', 'kyc', 'artisanProfile', 'plans'])
            ->whereKey($user->getKey())
            ->firstOrFail();
    }

    /**
     * @return Collection<int, Job>
     */
    public function recentBookingsFor(User $customer, int $limit = 20)
    {
        return $customer->jobsAsCustomer()
            ->with(['service', 'artisan:id,name'])
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function suspendUser(User $user, Admin $admin): void
    {
        abort_if(in_array($user->user_type, [UserType::Admin, UserType::SubAdmin], true), 422);

        DB::transaction(function () use ($user, $admin) {
            if (! $user->is_active) {
                return;
            }
            $user->forceFill(['is_active' => false])->save();
            activity()
                ->causedBy($admin)
                ->performedOn($user)
                ->log('user.suspended');
        });
    }

    public function reinstateUser(User $user, Admin $admin): void
    {
        DB::transaction(function () use ($user, $admin) {
            if ($user->is_active) {
                return;
            }
            $user->forceFill(['is_active' => true])->save();
            activity()
                ->causedBy($admin)
                ->performedOn($user)
                ->log('user.reinstated');
        });
    }
}
