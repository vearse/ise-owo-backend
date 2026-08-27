<?php

declare(strict_types=1);

namespace App\Services\Jobs;

use App\Enums\JobStatus;
use App\Models\Job;
use Illuminate\Validation\ValidationException;

final class JobStatusTransitionService
{
    public const ERROR_CODE = 'JOB_STATUS_TRANSITION_INVALID';

    /**
     * Map of from-status value => allowed to-status values (marketplace / normal flows).
     *
     * @var array<string, list<string>>
     */
    private const MATRIX = [
        'pending' => ['dispatching', 'cancelled'],
        'dispatching' => ['accepted', 'cancelled'],
        'accepted' => ['on_the_way', 'in_progress', 'cancelled', 'dispatching'],
        'on_the_way' => ['artisan_arrived', 'in_progress', 'cancelled', 'dispatching'],
        'artisan_arrived' => ['in_progress', 'cancelled', 'dispatching'],
        'in_progress' => ['completed', 'cancelled', 'disputed'],
        'completed' => ['disputed'],
        'cancelled' => [],
        'disputed' => [],
    ];

    /**
     * Admin / system may short-circuit assignment or restore from dispute.
     *
     * @var array<string, list<string>>
     */
    private const ADMIN_MATRIX = [
        'pending' => ['dispatching', 'accepted', 'cancelled', 'disputed'],
        'dispatching' => ['accepted', 'cancelled', 'disputed'],
        'accepted' => ['on_the_way', 'in_progress', 'cancelled', 'completed', 'disputed', 'dispatching'],
        'on_the_way' => ['artisan_arrived', 'in_progress', 'cancelled', 'completed', 'disputed', 'dispatching'],
        'artisan_arrived' => ['in_progress', 'cancelled', 'completed', 'disputed', 'dispatching'],
        'in_progress' => ['completed', 'cancelled', 'disputed'],
        'completed' => ['disputed'],
        'cancelled' => [],
        'disputed' => ['pending', 'dispatching', 'accepted', 'on_the_way', 'artisan_arrived', 'in_progress', 'completed', 'cancelled'],
    ];

    public function assertTransition(Job $job, JobStatus $from, JobStatus $to, bool $asAdmin = false): void
    {
        if ($from === $to) {
            return;
        }

        $this->assertPublicationRules($job, $from, $to);

        $matrix = $asAdmin ? self::ADMIN_MATRIX : self::MATRIX;
        $allowed = $matrix[$from->value] ?? [];
        if (! in_array($to->value, $allowed, true)) {
            throw ValidationException::withMessages([
                'code' => [self::ERROR_CODE],
                'status' => [trans('Invalid job status transition.')],
            ]);
        }
    }

    public function canTransition(JobStatus $from, JobStatus $to, bool $asAdmin = false): bool
    {
        if ($from === $to) {
            return true;
        }
        $matrix = $asAdmin ? self::ADMIN_MATRIX : self::MATRIX;
        $allowed = $matrix[$from->value] ?? [];

        return in_array($to->value, $allowed, true);
    }

    private function assertPublicationRules(Job $job, JobStatus $from, JobStatus $to): void
    {
        if ($job->isPublished()) {
            return;
        }

        $onlyCancel = $to === JobStatus::Cancelled;
        $fromPending = $from === JobStatus::Pending;
        if (! $onlyCancel || ! $fromPending) {
            throw ValidationException::withMessages([
                'code' => [self::ERROR_CODE],
                'status' => [trans('Unpublished bookings cannot change status this way.')],
            ]);
        }
    }
}
