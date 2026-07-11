<?php

declare(strict_types=1);

namespace App\Services\Engagement;

use App\Enums\JobStatus;
use App\Enums\UserType;
use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Carbon;

final class ReEngagementService
{
    /**
     * Record app activity: update last seen and reset the re-engagement send counter.
     */
    public function recordActivity(User $user): void
    {
        try {
            $user->forceFill([
                'last_seen_at' => now(),
                'reengagement_milestone_sent' => null,
            ])->saveQuietly();
        } catch (\Throwable) {
            // Schema may lag (missing reengagement_milestone_sent) — still record last_seen when possible.
            try {
                $user->forceFill(['last_seen_at' => now()])->saveQuietly();
            } catch (\Throwable) {
                // Swallow — callers must not 500 because of engagement bookkeeping.
            }
        }
    }

    /**
     * Days to wait before the next send, based on how many notifications were
     * already sent in the current inactivity cycle.
     */
    public function intervalDaysForSendCount(int $sendCount): int
    {
        $base = (int) config('reengagement.base_interval_days', 2);
        $stepEvery = max(1, (int) config('reengagement.interval_step_every_n_sends', 3));

        return $base + intdiv(max(0, $sendCount), $stepEvery);
    }

    /**
     * Resolve the next send number (1-based) or null if no send applies.
     */
    public function resolveNextSend(User $user): ?int
    {
        if (! $this->shouldSend($user)) {
            return null;
        }

        return $this->currentSendCount($user) + 1;
    }

    public function shouldSend(User $user): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->last_seen_at === null) {
            return false;
        }

        if ($this->hasActiveBooking($user)) {
            return false;
        }

        $sent = $this->currentSendCount($user);
        $max = (int) config('reengagement.max_send_count', 30);
        if ($sent >= $max) {
            return false;
        }

        $interval = $this->intervalDaysForSendCount($sent);
        if ($this->inactiveDays($user) < $interval) {
            return false;
        }

        if (! $this->resendIntervalAllows($user, $interval)) {
            return false;
        }

        return true;
    }

    public function hasActiveBooking(User $user): bool
    {
        $terminal = [JobStatus::Completed->value, JobStatus::Cancelled->value];

        $asCustomer = Job::query()
            ->operational()
            ->where('customer_id', $user->id)
            ->whereNotIn('status', $terminal)
            ->exists();

        if ($asCustomer) {
            return true;
        }

        return Job::query()
            ->operational()
            ->where('artisan_id', $user->id)
            ->whereNotIn('status', $terminal)
            ->exists();
    }

    public function customerHasCompletedBooking(User $user): bool
    {
        return Job::query()
            ->operational()
            ->where('customer_id', $user->id)
            ->where('status', JobStatus::Completed->value)
            ->exists();
    }

    /**
     * Message tier (3, 7, 14, 30) used for copy lookup from upcoming send count.
     */
    public function messageTierForSendCount(int $sendCount): int
    {
        if ($sendCount <= 2) {
            return 3;
        }
        if ($sendCount <= 5) {
            return 7;
        }
        if ($sendCount <= 9) {
            return 14;
        }

        return 30;
    }

    /**
     * @return array{title: string, body: string, tier: int}
     */
    public function messageFor(User $user, int $sendCount): array
    {
        $tier = $this->messageTierForSendCount($sendCount);
        $tier = $this->effectiveMessageTier($user, $tier);

        $audience = $this->audienceKey($user);
        $messages = config('reengagement.messages', []);
        $titles = config('reengagement.titles', []);

        $tierMessages = is_array($messages[$tier] ?? null) ? $messages[$tier] : [];
        $tierTitles = is_array($titles[$tier] ?? null) ? $titles[$tier] : [];

        $body = $tierMessages[$audience]
            ?? $tierMessages['both']
            ?? 'Come back and see what\'s new on Ise Owo.';

        $title = $tierTitles[$audience]
            ?? $tierTitles['both']
            ?? 'Ise Owo';

        return [
            'title' => (string) $title,
            'body' => (string) $body,
            'tier' => $tier,
        ];
    }

    public function markSent(User $user): void
    {
        $user->forceFill([
            'reengagement_milestone_sent' => $this->currentSendCount($user) + 1,
            'last_reengagement_notification_at' => now(),
        ])->save();
    }

    private function currentSendCount(User $user): int
    {
        return (int) ($user->reengagement_milestone_sent ?? 0);
    }

    private function inactiveDays(User $user): int
    {
        $lastSeen = $user->last_seen_at;
        if (! $lastSeen instanceof Carbon) {
            return 0;
        }

        return (int) $lastSeen->diffInDays(now());
    }

    private function resendIntervalAllows(User $user, int $intervalDays): bool
    {
        $lastSent = $user->last_reengagement_notification_at;

        if ($lastSent === null) {
            return true;
        }

        return $lastSent->lte(now()->subDays($intervalDays));
    }

    private function effectiveMessageTier(User $user, int $tier): int
    {
        if ($user->user_type !== UserType::User) {
            return $tier;
        }

        $acquisition = config('reengagement.customer_acquisition_tiers', [3, 7]);
        if (! is_array($acquisition)) {
            return $tier;
        }

        if (! in_array($tier, $acquisition, true)) {
            return $tier;
        }

        if ($this->customerHasCompletedBooking($user)) {
            return 14;
        }

        return $tier;
    }

    private function audienceKey(User $user): string
    {
        return $user->user_type === UserType::Artisan ? 'artisan' : 'customer';
    }
}
