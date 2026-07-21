<?php

declare(strict_types=1);

namespace App\Services\Engagement;

use App\Enums\ArtisanProfileStatus;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Services\Artisan\ArtisanReadinessService;
use Illuminate\Support\Carbon;

final class ArtisanProfileSubmitNudgeService
{
    public function __construct(
        private readonly ArtisanReadinessService $readiness,
    ) {}

    public function resolveNextSend(ArtisanProfile $profile): ?int
    {
        if (! $this->shouldSend($profile)) {
            return null;
        }

        return $this->currentSendCount($profile) + 1;
    }

    public function shouldSend(ArtisanProfile $profile): bool
    {
        $user = $profile->user;
        if (! $user instanceof User || ! $user->is_active) {
            return false;
        }

        if ($profile->verification_submitted_at !== null) {
            return false;
        }

        $blockedStatuses = [
            ArtisanProfileStatus::PendingReview->value,
            ArtisanProfileStatus::Approved->value,
        ];
        if (in_array((string) $profile->profile_status, $blockedStatuses, true)) {
            return false;
        }

        $completion = $this->readiness->calculateCompletion($profile);
        if ($completion <= (int) config('artisan_profile_nudge.min_completion_percent', 20)) {
            return false;
        }

        $sent = $this->currentSendCount($profile);
        if ($sent >= (int) config('artisan_profile_nudge.max_send_count', 3)) {
            return false;
        }

        if (! $this->dailyIntervalAllows($profile)) {
            return false;
        }

        return true;
    }

    /**
     * @return array{title: string, body: string, completion: int, can_submit: bool}
     */
    public function messageFor(ArtisanProfile $profile, int $sendCount): array
    {
        $completion = $this->readiness->calculateCompletion($profile);
        $canSubmit = $this->readiness->canSubmitForReview($profile);

        $titleKey = $canSubmit ? 'ready_to_submit_titles' : 'titles';
        $bodyKey = $canSubmit ? 'ready_to_submit_bodies' : 'bodies';

        $titles = config("artisan_profile_nudge.{$titleKey}", []);
        $bodies = config("artisan_profile_nudge.{$bodyKey}", []);

        $title = is_array($titles) ? (string) ($titles[$sendCount] ?? 'Finish your profile') : 'Finish your profile';
        $bodyTemplate = is_array($bodies)
            ? (string) ($bodies[$sendCount] ?? 'Complete your profile on Ise Owo.')
            : 'Complete your profile on Ise Owo.';

        $body = str_replace('{completion}', (string) $completion, $bodyTemplate);

        return [
            'title' => $title,
            'body' => $body,
            'completion' => $completion,
            'can_submit' => $canSubmit,
        ];
    }

    public function markSent(ArtisanProfile $profile): void
    {
        $profile->forceFill([
            'profile_submit_nudge_count' => $this->currentSendCount($profile) + 1,
            'last_profile_submit_nudge_at' => now(),
        ])->save();
    }

    public function resetNudgeTracking(ArtisanProfile $profile): void
    {
        $profile->forceFill([
            'profile_submit_nudge_count' => 0,
            'last_profile_submit_nudge_at' => null,
        ])->saveQuietly();
    }

    private function currentSendCount(ArtisanProfile $profile): int
    {
        return (int) ($profile->profile_submit_nudge_count ?? 0);
    }

    private function dailyIntervalAllows(ArtisanProfile $profile): bool
    {
        $lastSent = $profile->last_profile_submit_nudge_at;
        if (! $lastSent instanceof Carbon) {
            return true;
        }

        $intervalDays = max(1, (int) config('artisan_profile_nudge.interval_days', 1));

        return $lastSent->lte(now()->subDays($intervalDays));
    }
}
