<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\CancellationParty;
use App\Enums\CancellationReasonCode;
use App\Enums\JobEventName;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Models\Admin;
use App\Models\Job;
use App\Models\JobEvent;
use App\Services\Audit\AuditService;
use App\Services\Jobs\JobCancellationOrchestrator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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

    public function canAdminRestore(Job $job): bool
    {
        return $job->status === JobStatus::Cancelled;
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

    public function restoreCancelledByAdmin(Job $job, Admin $admin, ?string $note = null): Job
    {
        if ($job->status !== JobStatus::Cancelled) {
            throw ValidationException::withMessages([
                'job' => 'Only cancelled bookings can be restored from the admin desk.',
            ]);
        }

        $trimmedNote = $note !== null ? trim($note) : '';
        $cancellationEvent = JobEvent::query()
            ->where('job_id', $job->id)
            ->where('event', JobEventName::Cancelled->value)
            ->latest('created_at')
            ->first();
        $fromStatus = $cancellationEvent && $cancellationEvent->from_status !== null
            ? JobStatus::tryFrom((string) $cancellationEvent->from_status) ?? JobStatus::Pending
            : JobStatus::Pending;

        return DB::transaction(function () use ($job, $admin, $trimmedNote, $fromStatus): Job {
            $job->refresh();
            $job->forceFill([
                'status' => $fromStatus,
                'cancellation_reason' => null,
                'cancellation_reason_code' => null,
                'cancellation_note' => null,
                'cancellation_party' => null,
                'cancelled_at' => null,
                'cancelled_by' => null,
            ])->save();

            $job->cancellation()->delete();

            $this->audit->log(
                action: 'job.admin_restored',
                auditable: $job,
                actor: $admin,
                metadata: [
                    'admin_id' => $admin->id,
                    'restored_from_status' => $job->status?->value ?? $fromStatus->value,
                    'note' => $trimmedNote !== '' ? $trimmedNote : null,
                ],
            );

            return $job->fresh(['cancellation']);
        });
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
