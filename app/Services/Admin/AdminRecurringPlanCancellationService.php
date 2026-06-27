<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\CancellationParty;
use App\Enums\CancellationReasonCode;
use App\Enums\JobStatus;
use App\Enums\RecurringOccurrenceStatus;
use App\Enums\RecurringPlanStatus;
use App\Models\Admin;
use App\Models\Job;
use App\Models\RecurringPlan;
use App\Services\Audit\AuditService;
use App\Services\Jobs\JobBookingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AdminRecurringPlanCancellationService
{
    public function __construct(
        private JobBookingService $jobBookings,
        private AuditService $audit,
    ) {}

    /**
     * @return list<RecurringPlanStatus>
     */
    public static function cancellablePlanStatuses(): array
    {
        return [
            RecurringPlanStatus::PendingArtisan,
            RecurringPlanStatus::Active,
            RecurringPlanStatus::Paused,
        ];
    }

    public function canCancelPlan(RecurringPlan $plan): bool
    {
        $status = $plan->status instanceof RecurringPlanStatus
            ? $plan->status
            : RecurringPlanStatus::tryFrom((string) $plan->status);

        return $status !== null && in_array($status, self::cancellablePlanStatuses(), true);
    }

    public function cancelPlanByAdmin(RecurringPlan $plan, Admin $admin, ?string $note): RecurringPlan
    {
        if (! $this->canCancelPlan($plan)) {
            throw ValidationException::withMessages([
                'plan' => 'This recurring booking cannot be cancelled in its current state.',
            ]);
        }

        $trimmedNote = $note !== null ? trim($note) : '';
        $reasonText = $trimmedNote !== '' ? $trimmedNote : 'Cancelled by platform admin.';

        $cancelled = DB::transaction(function () use ($plan, $reasonText): RecurringPlan {
            $plan->update(['status' => RecurringPlanStatus::Cancelled]);

            $occurrences = $plan->occurrences()
                ->whereIn('status', [
                    RecurringOccurrenceStatus::PendingConfirmation,
                    RecurringOccurrenceStatus::Confirmed,
                    RecurringOccurrenceStatus::AwaitingCustomerCompletion,
                ])
                ->with(['job'])
                ->get();

            foreach ($occurrences as $occurrence) {
                if ($occurrence->job_id) {
                    $job = $occurrence->job;
                    if ($job instanceof Job
                        && ! in_array($job->status, [JobStatus::Cancelled, JobStatus::Completed, JobStatus::Disputed], true)) {
                        $this->jobBookings->cancel(
                            $job,
                            null,
                            CancellationReasonCode::Other,
                            $reasonText,
                            CancellationParty::Admin,
                            asAdmin: true,
                        );
                    }
                }

                $occurrence->update(['status' => RecurringOccurrenceStatus::Cancelled]);
            }

            return $plan->fresh();
        });

        $this->audit->log(
            action: 'recurring_plan.admin_cancelled',
            auditable: $cancelled,
            actor: $admin,
            metadata: [
                'admin_id' => $admin->id,
                'note' => $trimmedNote !== '' ? $trimmedNote : null,
            ],
        );

        return $cancelled;
    }
}
