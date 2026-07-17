<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\RecurringPlanStatus;
use App\Models\Admin;
use App\Models\Job;
use App\Models\RecurringPlan;
use App\Services\Admin\AdminJobCancellationService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class AdminRecurringPlanQuery
{
    public function __construct(
        private AdminJobCancellationService $jobCancellations,
    ) {}

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginate(Request $request): LengthAwarePaginator
    {
        $perPage = max(5, min(100, (int) $request->input('per_page', 20)));

        $base = RecurringPlan::query()
            ->with([
                'customer:id,name,phone',
                'service:id,name',
                'preferredArtisan:id,name',
                'originalJob:id,uuid,title',
            ]);

        $this->applyFilters($base, $request);

        /** @var LengthAwarePaginator<RecurringPlan> $paginator */
        $paginator = $base->orderByDesc('id')->paginate($perPage)->withQueryString();

        /** @phpstan-ignore-next-line */
        return $paginator->through(fn (RecurringPlan $plan): array => $this->toRowDto($plan));
    }

    /**
     * @return array<string, mixed>
     */
    public function showPayload(RecurringPlan $plan, ?Admin $admin = null): array
    {
        $canCancelJobs = $admin !== null && $admin->can('jobs.override');
        $plan->load([
            'customer:id,name,phone,avatar',
            'service:id,name',
            'serviceCategory:id,name',
            'preferredArtisan:id,name,phone',
            'originalJob:id,uuid,title,status',
            'userLocation:id,label,street_address',
            'state:id,name',
            'lga:id,name',
            'occurrences' => fn ($q) => $q->with('job:id,uuid,title,status')->limit(50),
            'dispatches' => fn ($q) => $q->with('artisan:id,name')->orderByDesc('id')->limit(20),
        ]);

        $status = $plan->status instanceof RecurringPlanStatus ? $plan->status : RecurringPlanStatus::Active;

        return [
            'id' => $plan->id,
            'uuid' => $plan->uuid,
            'status' => $status->value,
            'status_label' => $status->label(),
            'frequency' => $plan->frequency?->value ?? (string) $plan->frequency,
            'billing_frequency' => $plan->billing_frequency?->value ?? (string) $plan->billing_frequency,
            'agreed_price' => (string) $plan->agreed_price,
            'billing_amount' => $plan->billing_amount !== null ? (string) $plan->billing_amount : null,
            'next_occurrence_date' => optional($plan->next_occurrence_date)->format('Y-m-d'),
            'next_billing_date' => optional($plan->next_billing_date)->format('Y-m-d'),
            'anchor_date' => optional($plan->anchor_date)->format('Y-m-d'),
            'preferred_time' => $plan->preferred_time,
            'auto_confirm' => (bool) $plan->auto_confirm,
            'auto_payment' => (bool) $plan->auto_payment,
            'allow_artisan_replacement' => (bool) $plan->allow_artisan_replacement,
            'total_occurrences' => (int) $plan->total_occurrences,
            'stopped_reason' => $plan->stopped_reason,
            'area' => $plan->area,
            'street_address' => $plan->street_address,
            'created_at' => optional($plan->created_at)->toIso8601String(),
            'customer' => $plan->customer
                ? ['id' => $plan->customer->id, 'name' => $plan->customer->name, 'phone' => $plan->customer->phone]
                : null,
            'service' => $plan->service ? ['id' => $plan->service->id, 'name' => $plan->service->name] : null,
            'service_category' => $plan->serviceCategory ? ['name' => $plan->serviceCategory->name] : null,
            'preferred_artisan' => $plan->preferredArtisan
                ? ['id' => $plan->preferredArtisan->id, 'name' => $plan->preferredArtisan->name]
                : null,
            'original_job' => $plan->originalJob
                ? ['id' => $plan->originalJob->id, 'uuid' => $plan->originalJob->uuid, 'title' => $plan->originalJob->title]
                : null,
            'location' => [
                'label' => $plan->userLocation?->label,
                'street_address' => $plan->street_address ?? $plan->userLocation?->street_address,
                'state' => $plan->state?->name,
                'lga' => $plan->lga?->name,
                'area' => $plan->area,
            ],
            'occurrences' => $plan->occurrences->map(function ($o) use ($canCancelJobs): array {
                $jobPayload = null;
                if ($o->job) {
                    $job = $o->job;
                    $jobPayload = [
                        'id' => $job->id,
                        'uuid' => $job->uuid,
                        'title' => $job->title,
                        'status' => $job->status?->value ?? (string) $job->status,
                        'can_admin_cancel' => $canCancelJobs
                            && $job instanceof Job
                            && $this->jobCancellations->canAdminCancel($job),
                    ];
                }

                return [
                    'id' => $o->id,
                    'scheduled_for' => optional($o->scheduled_for)->format('Y-m-d'),
                    'status' => $o->status?->value ?? (string) $o->status,
                    'job' => $jobPayload,
                ];
            })->values()->all(),
            'dispatches' => $plan->dispatches->map(fn ($d): array => [
                'id' => $d->id,
                'status' => $d->status?->value ?? (string) $d->status,
                'artisan' => $d->artisan ? ['id' => $d->artisan->id, 'name' => $d->artisan->name] : null,
                'created_at' => optional($d->created_at)->toIso8601String(),
            ])->values()->all(),
        ];
    }

    private function applyFilters(Builder $q, Request $request): void
    {
        $status = $request->string('status')->toString();
        if ($status !== '' && $status !== 'all') {
            $try = RecurringPlanStatus::tryFrom($status);
            if ($try instanceof RecurringPlanStatus) {
                $q->where('status', $try);
            }
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            if ($term !== '') {
                $escaped = sprintf('%%%s%%', addcslashes($term, '\\%_'));
                $q->where(function (Builder $w) use ($escaped): void {
                    $w->where('uuid', 'like', $escaped)
                        ->orWhereHas('customer', function (Builder $cq) use ($escaped): void {
                            $cq->whereRaw('LOWER(users.name) LIKE LOWER(?)', [$escaped])
                                ->orWhere('users.phone', 'like', $escaped);
                        })
                        ->orWhereHas('service', function (Builder $sq) use ($escaped): void {
                            $sq->whereRaw('LOWER(services.name) LIKE LOWER(?)', [$escaped]);
                        });
                });
            }
        }

        $dateFrom = $request->string('date_from')->toString();
        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $q->whereDate('created_at', '>=', $dateFrom);
        }

        $dateTo = $request->string('date_to')->toString();
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $q->whereDate('created_at', '<=', $dateTo);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function toRowDto(RecurringPlan $plan): array
    {
        $status = $plan->status instanceof RecurringPlanStatus ? $plan->status : RecurringPlanStatus::Active;

        return [
            'id' => $plan->id,
            'uuid' => $plan->uuid,
            'status' => $status->value,
            'status_label' => $status->label(),
            'frequency' => $plan->frequency?->value ?? (string) $plan->frequency,
            'agreed_price' => (string) $plan->agreed_price,
            'next_occurrence_date' => optional($plan->next_occurrence_date)->format('Y-m-d'),
            'customer' => ['id' => $plan->customer_id, 'name' => $plan->customer?->name],
            'service' => ['name' => $plan->service?->name],
            'preferred_artisan' => ['name' => $plan->preferredArtisan?->name],
            'original_job' => $plan->originalJob
                ? ['id' => $plan->originalJob->id, 'title' => $plan->originalJob->title]
                : null,
            'created_at' => optional($plan->created_at)->toIso8601String(),
        ];
    }
}
