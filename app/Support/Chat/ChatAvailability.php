<?php

declare(strict_types=1);

namespace App\Support\Chat;

use App\Enums\JobStatus;
use App\Models\AppSetting;
use App\Models\Job;

final class ChatAvailability
{
    public const COMPLETED_CHAT_HOURS = 6;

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
        // Recurring visits are pre-agreed with an assigned artisan and follow their own
        // availability rule. Regular (one-off) jobs keep the exact status-gated behaviour below.
        if ($job->recurring_plan_id !== null) {
            return self::recurringJobAllowsChat($job);
        }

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

    /**
     * Resolve the artisan a chat is with. For recurring visits the per-occurrence job may not
     * have been formally accepted yet, so fall back to the plan's agreed (preferred) artisan.
     */
    public static function resolveArtisanId(Job $job): ?int
    {
        if ($job->artisan_id !== null) {
            return (int) $job->artisan_id;
        }

        if ($job->recurring_plan_id === null) {
            return null;
        }

        $plan = $job->relationLoaded('recurringPlan')
            ? $job->recurringPlan
            : $job->recurringPlan()->first();

        return $plan?->preferred_artisan_id !== null ? (int) $plan->preferred_artisan_id : null;
    }

    /**
     * A recurring occurrence is already agreed with the assigned artisan, so messaging opens as
     * soon as the visit is booked — it does not require a fresh dispatch/accept per visit.
     */
    private static function recurringJobAllowsChat(Job $job): bool
    {
        if ($job->customer_id === null || self::resolveArtisanId($job) === null) {
            return false;
        }

        $status = $job->status instanceof JobStatus
            ? $job->status
            : JobStatus::tryFrom((string) $job->status);

        if (! $status instanceof JobStatus) {
            return false;
        }

        if ($status === JobStatus::Cancelled) {
            return false;
        }

        if ($status === JobStatus::Completed) {
            return self::completedChatWindowOpen($job);
        }

        return true;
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
