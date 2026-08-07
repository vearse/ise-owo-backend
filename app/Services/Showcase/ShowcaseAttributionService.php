<?php

declare(strict_types=1);

namespace App\Services\Showcase;

use App\Enums\ShowcaseVideoStatus;
use App\Models\ArtisanProfile;
use App\Models\ShowcaseVideo;
use App\Models\Job;
use App\Models\User;
use App\Models\UserSetting;
use App\Notifications\Showcase\ShowcaseBookingStartedNotification;
use App\Services\Notifications\NotificationTopicGate;
use Illuminate\Support\Facades\DB;

final class ShowcaseAttributionService
{
    public function onJobPublished(Job $job): void
    {
        if ($job->attribution_showcase_video_id === null) {
            return;
        }

        DB::transaction(function () use ($job): void {
            $row = ShowcaseVideo::query()->lockForUpdate()->find($job->attribution_showcase_video_id);
            if ($row === null || $row->status !== ShowcaseVideoStatus::Active) {
                return;
            }

            $row->increment('bookings_started_count');

            $artisanUser = $row->artisanProfile?->user;
            if ($artisanUser !== null) {
                NotificationTopicGate::notify(
                    $artisanUser,
                    UserSetting::NOTIFICATION_SHOWCASE,
                    new ShowcaseBookingStartedNotification($row, $job),
                );
            }
        });
    }

    public function onJobCompleted(Job $job): void
    {
        if ($job->attribution_showcase_video_id === null) {
            return;
        }

        DB::transaction(function () use ($job): void {
            $row = ShowcaseVideo::query()->lockForUpdate()->find($job->attribution_showcase_video_id);
            if ($row === null) {
                return;
            }

            $row->increment('bookings_completed_count');
        });
    }
}
