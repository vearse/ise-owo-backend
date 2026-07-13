<?php

namespace App\Services\Artisan;

use App\Enums\StrikeStatus;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\ArtisanStrike;
use App\Models\Job;
use App\Models\User;
use App\Notifications\Payments\AccountReinstatedNotification;
use App\Notifications\Payments\AccountSuspendedNotification;
use App\Notifications\Payments\ArtisanStrikeNotification;
use App\Services\Audit\AuditService;
use App\Services\Notifications\PersistInboxThenPushNotifier;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class StrikeService
{
    public function __construct(
        private ArtisanProfileService $profiles,
        private AuditService $audit,
    ) {}

    public function addStrike(
        ArtisanProfile $profile,
        string $reasonCode,
        string $description,
        ?Job $job = null,
        ?User $issuedBy = null,
        ?float $hoursOverride = null,
    ): ArtisanStrike {
        return DB::transaction(function () use ($profile, $reasonCode, $description, $job, $issuedBy, $hoursOverride): ArtisanStrike {
            /** @var ArtisanProfile $locked */
            $locked = ArtisanProfile::query()->whereKey($profile->id)->lockForUpdate()->firstOrFail();

            $hours = $hoursOverride ?? $this->resolveSuspensionHours();
            $base = $locked->suspended_until && $locked->suspended_until->isFuture()
                ? $locked->suspended_until
                : now();
            $newUntil = $base->copy()->addHours($hours);

            $wasSuspended = $locked->profile_status === 'suspended';

            $strike = ArtisanStrike::query()->create([
                'artisan_profile_id' => $locked->id,
                'job_id' => $job?->id,
                'reason_code' => $reasonCode,
                'description' => $description,
                'suspension_hours' => $hours,
                'suspended_until' => $newUntil,
                'issued_by_type' => $issuedBy ? 'admin' : 'system',
                'issued_by_id' => $issuedBy?->id,
                'status' => StrikeStatus::Active,
            ]);

            $locked->suspended_until = $newUntil;
            $locked->is_available = false;
            $locked->active_strike_count = $this->countActiveStrikes($locked);
            $locked->save();

            if (! $wasSuspended) {
                $this->profiles->transitionStatus($locked, 'suspended');
            } else {
                $locked->profile_status = 'suspended';
                $locked->save();
            }

            $this->audit->log(
                action: 'artisan.strike_issued',
                auditable: $locked,
                actor: $issuedBy,
                metadata: [
                    'strike_id' => $strike->id,
                    'reason_code' => $reasonCode,
                    'description' => $description,
                    'suspension_hours' => $hours,
                    'suspended_until' => $newUntil->toIso8601String(),
                    'job_uuid' => $job?->uuid,
                ],
            );

            $user = $locked->user;
            if ($user) {
                DB::afterCommit(function () use ($user, $strike, $locked, $wasSuspended): void {
                    PersistInboxThenPushNotifier::send(
                        $user,
                        new ArtisanStrikeNotification($strike, $locked),
                    );
                    if (! $wasSuspended) {
                        PersistInboxThenPushNotifier::send(
                            $user,
                            new AccountSuspendedNotification($locked),
                        );
                    }
                });
            }

            return $strike->fresh();
        });
    }

    public function clearStrike(ArtisanStrike $strike, Admin $admin, ?string $reason = null): ArtisanStrike
    {
        return DB::transaction(function () use ($strike, $admin, $reason): ArtisanStrike {
            $strike->refresh();
            if ($strike->status === StrikeStatus::Cleared) {
                return $strike;
            }

            $strike->update([
                'status' => StrikeStatus::Cleared,
                'cleared_by_id' => $admin->id,
                'cleared_at' => now(),
                'clear_reason' => $reason,
            ]);

            $profile = $strike->artisanProfile;
            $this->recalculateSuspension($profile);

            $this->audit->log(
                action: 'artisan.strike_cleared',
                auditable: $profile,
                actor: $admin,
                metadata: ['strike_id' => $strike->id, 'clear_reason' => $reason],
            );

            return $strike->fresh();
        });
    }

    public function reinstateNow(ArtisanProfile $profile, Admin $admin, ?string $reason = null): ArtisanProfile
    {
        return DB::transaction(function () use ($profile, $admin, $reason): ArtisanProfile {
            /** @var ArtisanProfile $locked */
            $locked = ArtisanProfile::query()->whereKey($profile->id)->lockForUpdate()->firstOrFail();

            $locked->suspended_until = null;
            $locked->is_available = true;
            $locked->save();

            if ($locked->profile_status === 'suspended') {
                $this->profiles->transitionStatus($locked, 'approved');
            }

            $this->audit->log(
                action: 'artisan.reinstated',
                auditable: $locked,
                actor: $admin,
                metadata: ['reason' => $reason],
            );

            $user = $locked->user;
            if ($user) {
                DB::afterCommit(function () use ($user, $locked): void {
                    PersistInboxThenPushNotifier::send(
                        $user,
                        new AccountReinstatedNotification($locked),
                    );
                });
            }

            return $locked->fresh();
        });
    }

    public function reinstateIfExpired(ArtisanProfile $profile): bool
    {
        if ($profile->profile_status !== 'suspended') {
            return false;
        }

        if ($profile->suspended_until && $profile->suspended_until->isFuture()) {
            return false;
        }

        $hasActiveExtension = ArtisanStrike::query()
            ->where('artisan_profile_id', $profile->id)
            ->where('status', StrikeStatus::Active)
            ->where('suspended_until', '>', now())
            ->exists();

        if ($hasActiveExtension) {
            $latest = ArtisanStrike::query()
                ->where('artisan_profile_id', $profile->id)
                ->where('status', StrikeStatus::Active)
                ->max('suspended_until');
            if ($latest) {
                $profile->suspended_until = Carbon::parse($latest);
                $profile->save();
            }

            return false;
        }

        return DB::transaction(function () use ($profile): bool {
            $locked = ArtisanProfile::query()->whereKey($profile->id)->lockForUpdate()->firstOrFail();

            ArtisanStrike::query()
                ->where('artisan_profile_id', $locked->id)
                ->where('status', StrikeStatus::Active)
                ->where('suspended_until', '<=', now())
                ->update(['status' => StrikeStatus::Expired]);

            $locked->suspended_until = null;
            $locked->is_available = true;
            $locked->active_strike_count = $this->countActiveStrikes($locked);
            $locked->save();

            if ($locked->profile_status === 'suspended') {
                $this->profiles->transitionStatus($locked, 'approved');
            }

            $user = $locked->user;
            if ($user) {
                DB::afterCommit(function () use ($user, $locked): void {
                    PersistInboxThenPushNotifier::send(
                        $user,
                        new AccountReinstatedNotification($locked),
                    );
                });
            }

            return true;
        });
    }

    public function recalculateSuspension(ArtisanProfile $profile): void
    {
        $latestActive = ArtisanStrike::query()
            ->where('artisan_profile_id', $profile->id)
            ->where('status', StrikeStatus::Active)
            ->orderByDesc('suspended_until')
            ->first();

        $profile->active_strike_count = $this->countActiveStrikes($profile);

        if ($latestActive && $latestActive->suspended_until->isFuture()) {
            $profile->suspended_until = $latestActive->suspended_until;
            $profile->is_available = false;
            if ($profile->profile_status !== 'suspended') {
                $this->profiles->transitionStatus($profile, 'suspended');
            }
            $profile->save();

            return;
        }

        $profile->suspended_until = null;
        $profile->is_available = true;
        $profile->save();

        if ($profile->profile_status === 'suspended') {
            $this->profiles->transitionStatus($profile, 'approved');
        }
    }

    public function countActiveStrikes(ArtisanProfile $profile): int
    {
        $decayDays = (int) config('cancellation_refunds.strike_decay_days', 90);
        $cutoff = now()->subDays($decayDays);

        return ArtisanStrike::query()
            ->where('artisan_profile_id', $profile->id)
            ->whereIn('status', [StrikeStatus::Active, StrikeStatus::Expired])
            ->where('created_at', '>=', $cutoff)
            ->count();
    }

    public function isStrikeSuspended(ArtisanProfile $profile): bool
    {
        return $profile->profile_status === 'suspended'
            && $profile->suspended_until
            && $profile->suspended_until->isFuture();
    }

    public function suspensionHoursRemaining(ArtisanProfile $profile): ?float
    {
        if (! $profile->suspended_until || ! $profile->suspended_until->isFuture()) {
            return null;
        }

        return round(now()->diffInMinutes($profile->suspended_until) / 60, 1);
    }

    private function resolveSuspensionHours(): float
    {
        $min = (int) config('cancellation_refunds.strike_suspension_hours_min', 4);
        $max = (int) config('cancellation_refunds.strike_suspension_hours_max', 6);
        $default = (int) config('cancellation_refunds.strike_suspension_hours_default', 5);

        if ($min >= $max) {
            return (float) $default;
        }

        return (float) random_int($min, $max);
    }
}
