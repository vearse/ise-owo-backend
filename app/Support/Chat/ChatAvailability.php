<?php

declare(strict_types=1);

namespace App\Support\Chat;

use App\Enums\JobStatus;
use App\Models\AppSetting;
use App\Models\Job;

final class ChatAvailability
{
    public const COMPLETED_CHAT_HOURS = 3;

    /** @var list<JobStatus> */
    private const STATUS_ORDER = [
        JobStatus::Pending,
        JobStatus::Dispatching,
        JobStatus::Accepted,
        JobStatus::OnTheWay,
        JobStatus::ArtisanArrived,
        JobStatus::InProgress,
        JobStatus::Completed,
        JobStatus::Disputed,
        JobStatus::Cancelled,
    ];

    public static function openAtStatus(): JobStatus
    {
        $raw = AppSetting::getString(
            AppSetting::KEY_CHAT_OPEN_AT_JOB_STATUS,
            JobStatus::Accepted->value,
        );

        return JobStatus::tryFrom($raw) ?? JobStatus::Accepted;
    }

    public static function jobAllowsChat(Job $job): bool
    {
        if ($job->customer_id === null || $job->artisan_id === null) {
            return false;
        }

        $status = $job->status instanceof JobStatus
            ? $job->status
            : JobStatus::tryFrom((string) $job->status);

        if (! $status instanceof JobStatus) {
            return false;
        }

        if (in_array($status, [JobStatus::Cancelled], true)) {
            return false;
        }

        if ($status === JobStatus::Completed) {
            return self::completedChatWindowOpen($job);
        }

        return self::rank($status) >= self::rank(self::openAtStatus());
    }

    public static function completedChatWindowOpen(Job $job): bool
    {
        if ($job->completed_at === null) {
            return false;
        }

        return $job->completed_at->copy()->addHours(self::COMPLETED_CHAT_HOURS)->isFuture();
    }

    private static function rank(JobStatus $status): int
    {
        $index = array_search($status, self::STATUS_ORDER, true);

        return $index === false ? 0 : (int) $index;
    }
}
