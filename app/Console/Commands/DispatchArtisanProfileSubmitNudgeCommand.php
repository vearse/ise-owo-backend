<?php

namespace App\Console\Commands;

use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\UserSetting;
use App\Notifications\ArtisanProfileSubmitNudgeNotification;
use App\Services\Engagement\ArtisanProfileSubmitNudgeService;
use App\Services\Notifications\NotificationTopicGate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DispatchArtisanProfileSubmitNudgeCommand extends Command
{
    protected $signature = 'artisan-profile-nudge:dispatch';

    protected $description = 'Daily nudge for artisans who started their profile but have not submitted for review (max 3)';

    public function handle(ArtisanProfileSubmitNudgeService $nudgeService): int
    {
        $maxSends = (int) config('artisan_profile_nudge.max_send_count', 3);
        $intervalDays = max(1, (int) config('artisan_profile_nudge.interval_days', 1));
        $resendThreshold = now()->subDays($intervalDays);

        ArtisanProfile::query()
            ->whereNull('verification_submitted_at')
            ->where('profile_submit_nudge_count', '<', $maxSends)
            ->where(function ($query) use ($resendThreshold): void {
                $query->whereNull('last_profile_submit_nudge_at')
                    ->orWhere('last_profile_submit_nudge_at', '<=', $resendThreshold);
            })
            ->whereNotIn('profile_status', ['pending_review', 'approved'])
            ->whereHas('user', function ($query): void {
                $query->where('is_active', true)
                    ->where('user_type', UserType::Artisan);
            })
            ->with('user')
            ->orderBy('id')
            ->chunkById(100, function ($profiles) use ($nudgeService): void {
                foreach ($profiles as $profile) {
                    DB::transaction(function () use ($profile, $nudgeService): void {
                        $fresh = ArtisanProfile::query()->whereKey($profile->id)->lockForUpdate()->first();
                        if (! $fresh) {
                            return;
                        }

                        $user = $fresh->user;
                        if (! $user) {
                            return;
                        }

                        $sendCount = $nudgeService->resolveNextSend($fresh);
                        if ($sendCount === null) {
                            return;
                        }

                        $copy = $nudgeService->messageFor($fresh, $sendCount);

                        NotificationTopicGate::notify(
                            $user,
                            UserSetting::NOTIFICATION_PROMOS_REFERRALS,
                            new ArtisanProfileSubmitNudgeNotification(
                                sendCount: $sendCount,
                                completion: $copy['completion'],
                                canSubmitForReview: $copy['can_submit'],
                                title: $copy['title'],
                                body: $copy['body'],
                            ),
                        );

                        $nudgeService->markSent($fresh);
                    });
                }
            });

        return self::SUCCESS;
    }
}
