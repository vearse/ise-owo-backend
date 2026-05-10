<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\PlanStatus;
use App\Enums\UserType;
use App\Models\Admin;
use App\Models\Job;
use App\Models\User;
use App\Models\UserKyc;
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
            ->with(['locations.state', 'locations.lga', 'artisanProfile', 'kyc']);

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
     * @param  LengthAwarePaginator<int, User>  $paginator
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

            $kyc = $user->relationLoaded('kyc') ? $user->kyc : null;
            $kycSummary = null;
            if ($kyc !== null) {
                $kycSummary = trim(($kyc->nin_status ?? '—').($kyc->nin_verified ? ' · NIN ✓' : ''));
            }
            $kycNeedsReview = $kyc instanceof UserKyc && $this->kycRecordAwaitingAdminApproval($kyc);
            $ap = $user->relationLoaded('artisanProfile') ? $user->artisanProfile : null;
            $profileStatus = null;
            if ($ap !== null) {
                $profileStatus = is_string($ap->profile_status) ? $ap->profile_status : (string) $ap->profile_status;
            }

            return [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'username' => $user->username,
                'user_type' => $user->user_type instanceof UserType ? $user->user_type->value : (string) $user->user_type,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at?->toIso8601String() ?? '',
                'last_seen_at' => $user->last_seen_at?->toIso8601String(),
                'is_phone_verified' => (bool) $user->is_phone_verified,
                'whatsapp_number' => $user->whatsapp_number,
                'kyc_summary' => $kycSummary,
                'kyc_needs_review' => $kycNeedsReview,
                'artisan_profile_status' => $profileStatus,
                'default_address_verified' => $loc !== null ? (bool) $loc->address_verified : null,
                'default_address_verification_status' => $loc?->address_verification_status,
                'locations' => $locations->map(static function ($l): array {
                    return [
                        'is_default' => (bool) $l->is_default,
                        'state' => $l->relationLoaded('state') ? ['name' => $l->state?->name] : null,
                        'lga' => $l->relationLoaded('lga') ? ['name' => $l->lga?->name] : null,
                        'address_verified' => (bool) $l->address_verified,
                        'address_verification_status' => $l->address_verification_status,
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
            ->with([
                'locations.country',
                'locations.state',
                'locations.lga',
                'kyc',
                'artisanProfile',
                'plans' => fn ($q) => $q->orderByDesc('id')->limit(20),
                'referredBy:id,name',
            ])
            ->whereKey($user->getKey())
            ->firstOrFail();
    }

    /**
     * @return Collection<int, Job>
     */
    public function recentBookingsFor(User $customer, int $limit = 20): Collection
    {
        return $customer->jobsAsCustomer()
            ->with(['service', 'artisan:id,name'])
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function recentBookingsPayloadFor(User $customer, int $limit = 20): array
    {
        return $this->recentBookingsFor($customer, $limit)
            ->map(function (Job $job): array {
                return [
                    'id' => $job->id,
                    'uuid' => $job->uuid,
                    'title' => $job->title,
                    'status' => $job->status instanceof \BackedEnum ? $job->status->value : (string) $job->status,
                    'agreed_price' => $job->agreed_price,
                    'artisan' => $job->artisan ? ['name' => $job->artisan->name] : null,
                    'service' => $job->service ? ['name' => $job->service->name] : null,
                    'created_at' => $job->created_at?->toIso8601String(),
                ];
            })
            ->values()
            ->all();
    }

    public function approveUserKyc(User $user, Admin $admin, ?string $note): void
    {
        $kyc = $user->kyc;
        abort_if($kyc === null, 422, 'User has no KYC record.');
        abort_if(! $this->kycRecordAwaitingAdminApproval($kyc), 422, 'KYC is not awaiting approval.');

        DB::transaction(function () use ($user, $admin, $kyc, $note): void {
            $old = [
                'kyc_status' => (string) $kyc->kyc_status,
                'nin_status' => (string) ($kyc->nin_status ?? ''),
                'nin_verified' => (bool) $kyc->nin_verified,
                'nin_verified_at' => $kyc->nin_verified_at?->toIso8601String(),
            ];
            $kyc->forceFill([
                'kyc_status' => 'approved',
                'kyc_approved_at' => now(),
                'kyc_rejection_reason' => null,
                'approved_by' => $this->resolveApproverUserId($admin),
                'nin_status' => 'verified',
                'nin_verified' => true,
                'nin_verified_at' => now(),
                'nin_failure_reason' => null,
            ])->save();
            $kyc->refresh();

            activity()
                ->causedBy($admin)
                ->performedOn($user)
                ->withProperties([
                    'note' => $note,
                    'old' => $old,
                    'new' => [
                        'kyc_status' => (string) $kyc->kyc_status,
                        'kyc_approved_at' => $kyc->kyc_approved_at?->toIso8601String(),
                        'nin_status' => (string) $kyc->nin_status,
                        'nin_verified' => (bool) $kyc->nin_verified,
                        'nin_verified_at' => $kyc->nin_verified_at?->toIso8601String(),
                    ],
                ])
                ->log('user.kyc_approved');
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function formatUserForAdminDetail(User $user): array
    {
        $kyc = $user->kyc;
        $locations = $user->locations->map(function ($l): array {
            return [
                'id' => $l->id,
                'is_default' => (bool) $l->is_default,
                'label' => $l->label,
                'area' => $l->area,
                'street_address' => $l->street_address,
                'country' => $l->relationLoaded('country') && $l->country ? ['id' => $l->country->id, 'name' => $l->country->name] : null,
                'state' => $l->relationLoaded('state') && $l->state ? ['id' => $l->state->id, 'name' => $l->state->name] : null,
                'lga' => $l->relationLoaded('lga') && $l->lga ? ['id' => $l->lga->id, 'name' => $l->lga->name] : null,
                'latitude' => $l->latitude !== null ? (string) $l->latitude : null,
                'longitude' => $l->longitude !== null ? (string) $l->longitude : null,
                'place_id' => $l->place_id,
                'map_provider' => $l->map_provider,
                'address_verified' => (bool) $l->address_verified,
                'address_verification_status' => $l->address_verification_status,
                'address_verified_at' => $l->address_verified_at?->toIso8601String(),
                'address_manual_verified_at' => $l->address_manual_verified_at?->toIso8601String(),
                'address_manual_verification_note' => $l->address_manual_verification_note,
            ];
        })->values()->all();

        $ap = $user->artisanProfile;
        $plans = $user->relationLoaded('plans')
            ? $user->plans->map(static function ($plan): array {
                return [
                    'id' => $plan->id,
                    'title' => $plan->title,
                    'status' => $plan->status instanceof PlanStatus ? $plan->status->value : (string) $plan->status,
                    'remind_at' => $plan->remind_at?->toIso8601String(),
                ];
            })->values()->all()
            : [];

        $referredBy = $user->relationLoaded('referredBy') && $user->referredBy
            ? ['id' => $user->referredBy->id, 'name' => $user->referredBy->name]
            : null;

        $kycAwaiting = $kyc instanceof UserKyc && $this->kycRecordAwaitingAdminApproval($kyc);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'first_name' => $user->first_name,
            'middle_name' => $user->middle_name,
            'last_name' => $user->last_name,
            'username' => $user->username,
            'phone' => $user->phone,
            'email' => $user->email,
            'is_active' => $user->is_active,
            'is_phone_verified' => (bool) $user->is_phone_verified,
            'user_type' => $user->user_type instanceof UserType ? $user->user_type->value : (string) $user->user_type,
            'created_at' => $user->created_at?->toIso8601String() ?? '',
            'last_seen_at' => $user->last_seen_at?->toIso8601String(),
            'avatar' => ApiUserFormatter::publicAvatarUrl($user->avatar),
            'whatsapp_number' => $user->whatsapp_number,
            'whatsapp_optin' => (bool) $user->whatsapp_optin,
            'whatsapp_linked_at' => $user->whatsapp_linked_at?->toIso8601String(),
            'referral_code' => $user->referral_code,
            'referral_signup_count' => (int) ($user->referral_signup_count ?? 0),
            'referred_by' => $referredBy,
            'code_of_conduct_publish_accepted_at' => $user->code_of_conduct_publish_accepted_at?->toIso8601String(),
            'code_of_conduct_artisan_accepted_at' => $user->code_of_conduct_artisan_accepted_at?->toIso8601String(),
            'pin_set' => $user->pin_hash !== null && $user->pin_hash !== '',
            'require_pin_for_sensitive_actions' => (bool) $user->require_pin_for_sensitive_actions,
            'locations' => $locations,
            'kyc_awaits_admin_approval' => $kycAwaiting,
            'kyc' => $kyc !== null ? [
                'nin_status' => $kyc->nin_status,
                'nin_verified' => (bool) $kyc->nin_verified,
                'nin_masked' => $this->maskSensitiveId($kyc->nin),
                'kyc_status' => $kyc->kyc_status,
                'nin_admin_verification_detail' => $kyc->nin_admin_verification_detail,
                'nin_verified_at' => $kyc->nin_verified_at?->toIso8601String(),
                'kyc_approved_at' => $kyc->kyc_approved_at?->toIso8601String(),
                'kyc_rejection_reason' => $kyc->kyc_rejection_reason,
                'nin_first_name' => $kyc->nin_first_name,
                'nin_last_name' => $kyc->nin_last_name,
                'nin_date_of_birth' => $kyc->nin_date_of_birth?->toDateString(),
                'nin_failure_reason' => $kyc->nin_failure_reason,
                'nin_photo_url' => ApiUserFormatter::publicAvatarUrl($kyc->nin_photo_url),
                'face_verified' => (bool) $kyc->face_verified,
                'alt_id_type' => $kyc->alt_id_type,
                'alt_id_verified' => (bool) $kyc->alt_id_verified,
                'alt_id_masked' => $this->maskSensitiveId($kyc->alt_id_number),
            ] : null,
            'artisan_profile' => $ap !== null ? [
                'id' => $ap->id,
                'profile_status' => is_string($ap->profile_status) ? $ap->profile_status : (string) $ap->profile_status,
                'tier' => $ap->tier,
                'bio' => $ap->bio,
                'brand_name' => $ap->brand_name,
                'is_available' => (bool) $ap->is_available,
                'average_rating' => $ap->average_rating !== null ? (string) $ap->average_rating : null,
                'total_jobs' => $ap->total_jobs,
            ] : null,
            'plans' => $plans,
        ];
    }

    /**
     * NIN providers often set {@see UserKyc::$nin_status} to pending while
     * {@see UserKyc::$kyc_status} stays not_started; treat both as reviewable for admin approval.
     */
    private function kycRecordAwaitingAdminApproval(UserKyc $kyc): bool
    {
        $kycStatus = (string) $kyc->kyc_status;
        $ninStatus = strtolower(trim((string) ($kyc->nin_status ?? '')));

        if ($kycStatus === 'approved' && $kyc->nin_verified && $ninStatus === 'verified') {
            return false;
        }

        if ($kycStatus === 'approved') {
            return true;
        }

        if ($kycStatus === 'pending') {
            return true;
        }

        return $ninStatus === 'pending';
    }

    private function resolveApproverUserId(Admin $admin): ?int
    {
        $email = strtolower(trim($admin->email));
        if ($email === '') {
            return null;
        }

        /** @var int|string|null $id */
        $id = User::query()->whereRaw('LOWER(email) = ?', [$email])->value('id');

        return $id !== null ? (int) $id : null;
    }

    private function maskSensitiveId(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $len = mb_strlen($value);
        if ($len <= 4) {
            return str_repeat('•', $len);
        }

        return str_repeat('•', $len - 4).mb_substr($value, -4);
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
