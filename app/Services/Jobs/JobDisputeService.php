<?php

declare(strict_types=1);

namespace App\Services\Jobs;

use App\Enums\ChatSystemMessageKey;
use App\Enums\JobDisputeNoteVisibility;
use App\Enums\JobDisputeStatus;
use App\Enums\JobStatus;
use App\Models\Admin;
use App\Models\Job;
use App\Models\JobDispute;
use App\Models\JobDisputeNote;
use App\Models\User;
use App\Notifications\Payments\DisputeOpenedNotification;
use App\Services\Audit\AuditService;
use App\Services\Notifications\PersistInboxThenPushNotifier;
use App\Services\Chat\ConversationService;
use App\Services\Payments\EscrowService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class JobDisputeService
{
    public function __construct(
        private JobStatusTransitionService $statusTransitions,
        private ConversationService $conversations,
        private AuditService $audit,
        private EscrowService $escrow,
    ) {}

    /**
     * @param  array{category?:string|null, title:string, description:string, evidence_media_ids?:list<int>}  $data
     */
    public function raise(Job $job, User $raisedBy, array $data): JobDispute
    {
        return DB::transaction(function () use ($job, $raisedBy, $data): JobDispute {
            $job->refresh();
            if ($job->isDraft()) {
                throw ValidationException::withMessages(['job' => [trans('Disputes are only available after the booking is published.')]]);
            }

            $open = JobDispute::query()
                ->where('job_id', $job->id)
                ->openOrInReview()
                ->exists();

            if ($open) {
                throw ValidationException::withMessages(['job' => [trans('There is already an active dispute on this job.')]]);
            }

            $from = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;
            $this->statusTransitions->assertTransition($job, $from, JobStatus::Disputed);
            // info(['from' => $from]);

            $dispute = JobDispute::query()->create([
                'job_id' => $job->id,
                'raised_by_user_id' => $raisedBy->id,
                'status' => JobDisputeStatus::Open,
                'category' => $data['category'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'],
                'metadata' => [
                    'previous_job_status' => $from->value,
                    'evidence_media_ids' => $data['evidence_media_ids'] ?? [],
                ],
            ]);

            $job->status = JobStatus::Disputed;
            $job->save();

            $fresh = $job->fresh();
            $this->conversations->reopenForDispute($fresh);
            $this->conversations->recordStatusMessage($fresh, ChatSystemMessageKey::DisputeOpened);

            $this->audit->log(
                action: 'job.dispute_raised',
                auditable: $dispute,
                actor: $raisedBy,
                metadata: ['job_id' => $job->id],
            );

            $this->escrow->freezeForDispute($job->fresh());

            $freshJob = $job->fresh(['customer', 'artisan']);
            DB::afterCommit(function () use ($freshJob, $dispute): void {
                if ($freshJob->customer) {
                    PersistInboxThenPushNotifier::send($freshJob->customer, new DisputeOpenedNotification($freshJob, $dispute));
                }
                if ($freshJob->artisan) {
                    PersistInboxThenPushNotifier::send($freshJob->artisan, new DisputeOpenedNotification($freshJob, $dispute));
                }
            });

            return $dispute;
        });
    }

    public function resolve(
        JobDispute $dispute,
        Job $job,
        string $resolutionSummary,
        ?Admin $adminActor = null,
        ?User $userActor = null,
    ): JobDispute {
        return DB::transaction(function () use ($dispute, $job, $resolutionSummary, $adminActor, $userActor): JobDispute {
            if ($dispute->status === JobDisputeStatus::Resolved) {
                return $dispute;
            }

            $job->refresh();
            $previous = isset($dispute->metadata['previous_job_status'])
                ? JobStatus::tryFrom((string) $dispute->metadata['previous_job_status'])
                : null;

            $target = $previous ?? JobStatus::InProgress;

            $this->statusTransitions->assertTransition($job, JobStatus::Disputed, $target, true);

            $job->status = $target;
            $job->save();

            $dispute->status = JobDisputeStatus::Resolved;
            $dispute->resolution_summary = $resolutionSummary;
            $dispute->resolved_at = now();
            $dispute->save();

            if ($adminActor instanceof Admin) {
                $this->audit->log(
                    action: 'job.dispute_resolved',
                    auditable: $dispute,
                    actor: $adminActor,
                    metadata: ['job_id' => $job->id],
                );
            }

            unset($userActor);

            $fresh = $job->fresh();
            $this->conversations->recordStatusMessage($fresh, ChatSystemMessageKey::DisputeResolved);

            return $dispute->fresh() ?? $dispute;
        });
    }

    public function transitionDispute(JobDispute $dispute, JobDisputeStatus $to): JobDispute
    {
        $from = $dispute->status instanceof JobDisputeStatus ? $dispute->status : JobDisputeStatus::Open;

        $allowed = match (true) {
            $from === JobDisputeStatus::Open && $to === JobDisputeStatus::UnderReview => true,
            $from === JobDisputeStatus::UnderReview && $to === JobDisputeStatus::Escalated => true,
            $from === JobDisputeStatus::Escalated && $to === JobDisputeStatus::UnderReview => true,
            default => false,
        };

        if (! $allowed) {
            throw ValidationException::withMessages([
                'status' => [trans('Invalid dispute status transition.')],
            ]);
        }

        return DB::transaction(function () use ($dispute, $to, $from): JobDispute {
            $dispute->status = $to;
            $dispute->save();

            $actor = request()->user('admin');
            if ($actor instanceof Admin) {
                $this->audit->log(
                    action: 'job.dispute_updated',
                    auditable: $dispute,
                    actor: $actor,
                    oldValues: ['status' => $from->value],
                    newValues: ['status' => $to->value],
                );
            }

            return $dispute->fresh() ?? $dispute;
        });
    }

    public function assignStaff(JobDispute $dispute, ?int $adminId, ?int $userId): JobDispute
    {
        $dispute->assigned_admin_id = $adminId;
        $dispute->assigned_user_id = $userId;
        $dispute->save();

        return $dispute->fresh() ?? $dispute;
    }

    public function addNote(
        JobDispute $dispute,
        string $body,
        JobDisputeNoteVisibility $visibility,
        ?Admin $adminAuthor = null,
        ?User $userAuthor = null,
    ): JobDisputeNote {
        $note = JobDisputeNote::query()->create([
            'job_dispute_id' => $dispute->id,
            'author_admin_id' => $adminAuthor?->id,
            'author_user_id' => $userAuthor?->id,
            'body' => $body,
            'visibility' => $visibility->value,
        ]);

        $actor = $adminAuthor ?? $userAuthor;
        if ($actor !== null) {
            $this->audit->log(
                action: 'job.dispute_note_added',
                auditable: $dispute,
                actor: $actor,
                metadata: ['visibility' => $visibility->value],
            );
        }

        return $note;
    }
}
