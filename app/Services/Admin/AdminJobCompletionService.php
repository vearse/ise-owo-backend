<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\ChatSystemMessageKey;
use App\Enums\JobEventName;
use App\Enums\JobStatus;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\Job;
use App\Services\Artisan\ArtisanEarningRecorderService;
use App\Services\Artisan\ArtisanTierSyncService;
use App\Services\Audit\AuditService;
use App\Services\Chat\ConversationService;
use App\Services\Jobs\JobEventLogger;
use App\Services\Jobs\JobStatusTransitionService;
use App\Services\Notifications\JobLifecycleNotifier;
use App\Services\Recurring\RecurringJobFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AdminJobCompletionService
{
    public function __construct(
        private JobStatusTransitionService $statusTransitions,
        private JobEventLogger $events,
        private ArtisanEarningRecorderService $artisanEarnings,
        private ArtisanTierSyncService $tierSync,
        private JobLifecycleNotifier $jobNotifications,
        private ConversationService $conversations,
        private RecurringJobFactory $recurringJobs,
        private AuditService $audit,
    ) {}

    /**
     * Statuses operations may mark complete from the admin job desk.
     *
     * @return list<JobStatus>
     */
    public static function adminCompletableStatuses(): array
    {
        return [
            JobStatus::Accepted,
            JobStatus::OnTheWay,
            JobStatus::ArtisanArrived,
            JobStatus::InProgress,
        ];
    }

    public function canAdminComplete(Job $job): bool
    {
        $status = $job->status instanceof JobStatus ? $job->status : null;

        return $status !== null
            && in_array($status, self::adminCompletableStatuses(), true)
            && $job->isPublished();
    }

    public function completeByAdmin(Job $job, Admin $admin, ?string $note): Job
    {
        if (! $this->canAdminComplete($job)) {
            throw ValidationException::withMessages([
                'job' => 'This booking cannot be completed from the admin desk in its current state.',
            ]);
        }

        $trimmedNote = $note !== null ? trim($note) : '';
        $from = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;

        $fresh = DB::transaction(function () use ($job, $admin, $from, $trimmedNote): Job {
            $this->statusTransitions->assertTransition($job, $from, JobStatus::Completed, asAdmin: true);
            $job->update([
                'status' => JobStatus::Completed,
                'completed_at' => now(),
            ]);
            $this->events->log(
                $job,
                JobEventName::Completed,
                null,
                $from,
                JobStatus::Completed,
                array_filter([
                    'reason_code' => 'admin_completed',
                    'admin_id' => $admin->id,
                ]),
            );

            $out = $job->fresh();
            $this->artisanEarnings->recordForCompletedJob($out);
            $this->incrementArtisanTotalJobsForCompletedJob($out);

            $this->audit->log(
                action: 'job.admin_completed',
                auditable: $out,
                actor: $admin,
                metadata: [
                    'admin_id' => $admin->id,
                    'from_status' => $from->value,
                    'note' => $trimmedNote !== '' ? $trimmedNote : null,
                ],
            );

            return $out;
        });

        $this->jobNotifications->notifyPartiesJobCompletedByAdmin($fresh);
        $this->recurringJobs->markOccurrenceCompletedForJob($fresh);
        $this->conversations->recordStatusMessage($fresh, ChatSystemMessageKey::JobCompleted);
        $this->conversations->beginWindDownForCompletedJob($fresh);

        return $fresh;
    }

    private function incrementArtisanTotalJobsForCompletedJob(Job $job): void
    {
        if ($job->artisan_id === null) {
            return;
        }

        $profile = ArtisanProfile::query()
            ->where('user_id', $job->artisan_id)
            ->lockForUpdate()
            ->first();

        if ($profile) {
            $profile->increment('total_jobs');
            $this->tierSync->syncTierFromGrowthRules($profile->fresh());
        }
    }
}
