<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\CancellationParty;
use App\Enums\CancellationReasonCode;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Models\Admin;
use App\Models\Job;
use App\Services\Audit\AuditService;
use App\Services\Jobs\JobCancellationOrchestrator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

final class AdminJobCancellationService
{
    public function __construct(
        private JobCancellationOrchestrator $cancellations,
        private AuditService $audit,
    ) {}

    /**
     * Statuses operations may cancel from the admin job desk.
     *
     * @return list<JobStatus>
     */
    public static function adminCancellableStatuses(): array
    {
        return [
            JobStatus::Dispatching,
            JobStatus::Accepted,
            JobStatus::OnTheWay,
            JobStatus::ArtisanArrived,
            JobStatus::InProgress,
        ];
    }

    public function canAdminCancel(Job $job): bool
    {
        $status = $job->status instanceof JobStatus ? $job->status : null;

        return $status !== null
            && in_array($status, self::adminCancellableStatuses(), true)
            && ! in_array($status, [JobStatus::Cancelled, JobStatus::Completed, JobStatus::Disputed], true);
    }

    public function cancelByAdmin(Job $job, Admin $admin, ?string $note): Job
    {
        if (! $this->canAdminCancel($job)) {
            throw ValidationException::withMessages([
                'job' => 'This booking cannot be cancelled from the admin desk in its current state.',
            ]);
        }

        $trimmedNote = $note !== null ? trim($note) : '';
        $result = $this->cancellations->cancel(
            $job,
            null,
            CancellationReasonCode::Other,
            $trimmedNote !== '' ? $trimmedNote : 'Cancelled by platform admin.',
            CancellationParty::Admin,
            asAdmin: true,
        );
        $cancelled = $result['job'];

        $this->audit->log(
            action: 'job.admin_cancelled',
            auditable: $cancelled,
            actor: $admin,
            metadata: [
                'admin_id' => $admin->id,
                'note' => $trimmedNote !== '' ? $trimmedNote : null,
            ],
        );

        return $cancelled;
    }

    /**
     * Cancel jobs that have remained in `dispatching` without assignment longer than configured hours.
     *
     * @return array{cancelled: int, scanned: int}
     */
    public function cancelStaleDispatchingJobs(): array
    {
        $hours = (int) config('jobs.stale_dispatch_cancel_hours', 24);
        $cutoff = now()->subHours($hours);
        $cancelled = 0;
        $scanned = 0;

        $this->staleDispatchingJobsQuery($cutoff)->chunkById(50, function ($jobs) use (&$cancelled, &$scanned): void {
            foreach ($jobs as $job) {
                if (! $job instanceof Job) {
                    continue;
                }
                ++$scanned;
                if (! $this->canAdminCancel($job)) {
                    continue;
                }
                $this->cancellations->cancel(
                    $job,
                    null,
                    CancellationReasonCode::DispatchTimeout,
                    sprintf('No artisan accepted within %d hours.', (int) config('jobs.stale_dispatch_cancel_hours', 24)),
                    CancellationParty::System,
                    asAdmin: true,
                );
                ++$cancelled;
            }
        });

        return ['cancelled' => $cancelled, 'scanned' => $scanned];
    }

    private function staleDispatchingJobsQuery(Carbon $cutoff): Builder
    {
        $dispatching = JobStatus::Dispatching->value;

        return Job::query()
            ->where('status', JobStatus::Dispatching)
            ->where('publication_status', JobPublicationStatus::Published)
            ->whereNull('artisan_id')
            ->where(function ($outer) use ($cutoff, $dispatching): void {
                $outer->whereExists(function ($sub) use ($cutoff, $dispatching): void {
                    $sub->selectRaw('1')
                        ->from('job_events')
                        ->whereColumn('job_events.job_id', 'jobs.id')
                        ->where('job_events.to_status', $dispatching)
                        ->groupBy('job_events.job_id')
                        ->havingRaw('MAX(job_events.created_at) < ?', [$cutoff]);
                })->orWhere(function ($fallback) use ($cutoff, $dispatching): void {
                    $fallback->where('jobs.updated_at', '<', $cutoff)
                        ->whereNotExists(function ($sub) use ($dispatching): void {
                            $sub->selectRaw('1')
                                ->from('job_events')
                                ->whereColumn('job_events.job_id', 'jobs.id')
                                ->where('job_events.to_status', $dispatching);
                        });
                });
            });
    }
}
