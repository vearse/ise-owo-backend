<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Models\Job;
use App\Support\ApiUserFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class AdminJobIndexQuery
{
    /** Same set as dashboard “active”. */
    public static function activeStatusValues(): array
    {
        return [
            JobStatus::Accepted->value,
            JobStatus::OnTheWay->value,
            JobStatus::ArtisanArrived->value,
            JobStatus::InProgress->value,
        ];
    }

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginate(Request $request): LengthAwarePaginator
    {
        $perPage = (int) $request->input('per_page', 20);
        $perPage = max(5, min(100, $perPage));

        $base = Job::query()
            ->with([
                'customer:id,name,phone,avatar',
                'artisan:id,name,phone,avatar',
                'artisan.artisanProfile:id,user_id',
                'service:id,name',
                'serviceCategory:id,name',
                'state:id,name',
                'lga:id,name',
                'openSosAlert',
                'sourceRecurringPlan:id,original_job_id,uuid,status',
            ])
            ->whereNull('recurring_plan_id');

        $this->applyFilters($base, $request);

        /** @var LengthAwarePaginator<Job> $paginator */
        $paginator = $base->orderByDesc('id')->paginate($perPage)->withQueryString();

        /** @phpstan-ignore-next-line */
        return $paginator->through(fn (Job $job): array => $this->toRowDto($job));
    }

    private function applyFilters(Builder $q, Request $request): void
    {
        $pubRaw = trim($request->string('publication_status')->toString());
        if ($pubRaw === '' || strtolower($pubRaw) === 'published') {
            $q->where('publication_status', JobPublicationStatus::Published);
        } elseif (strtolower($pubRaw) !== 'all') {
            $pubTry = JobPublicationStatus::tryFrom($pubRaw);
            if ($pubTry instanceof JobPublicationStatus) {
                $q->where('publication_status', $pubTry);
            }
        }

        $status = $request->string('status')->toString();
        if ($status === 'pending') {
            $q->whereIn('status', [JobStatus::Pending, JobStatus::Dispatching]);
        } elseif ($status === 'active') {
            $q->whereIn('status', self::activeStatusValues());
            $scope = $request->string('active_scope')->toString();
            if ($scope === 'sos_open') {
                $q->whereHas('jobSosAlerts', function (Builder $j): void {
                    $j->whereNull('ended_at');
                });
            }
        } elseif ($status !== '' && $status !== 'all') {
            $cases = JobStatus::tryFrom($status);
            if ($cases instanceof JobStatus) {
                $q->where('status', $cases->value);
            }
        }

        $assignment = $request->string('assignment')->toString();
        if ($assignment === 'unassigned') {
            $q->whereNull('artisan_id')
                ->where('publication_status', JobPublicationStatus::Published)
                ->whereNotIn('status', [
                    JobStatus::Completed,
                    JobStatus::Cancelled,
                    JobStatus::Disputed,
                ]);
        } elseif ($assignment === 'assigned') {
            $q->whereNotNull('artisan_id');
        }

        if ($request->filled('service_category_id')) {
            $q->where('service_category_id', (int) $request->input('service_category_id'));
        }

        $dateFrom = $request->string('date_from')->toString();
        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $q->whereDate('created_at', '>=', $dateFrom);
        }

        $dateTo = $request->string('date_to')->toString();
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $q->whereDate('created_at', '<=', $dateTo);
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            if ($term !== '') {
                $escaped = sprintf('%%%s%%', addcslashes($term, '\\%_'));
                $q->where(function (Builder $w) use ($escaped): void {
                    $w->whereRaw('LOWER(jobs.title) LIKE LOWER(?)', [$escaped])
                        ->orWhere('jobs.uuid', 'like', $escaped)
                        ->orWhereHas('customer', function (Builder $cq) use ($escaped): void {
                            $cq->whereRaw('LOWER(users.name) LIKE LOWER(?)', [$escaped])
                                ->orWhere('users.phone', 'like', $escaped);
                        });
                });
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function toRowDto(Job $job): array
    {
        $status = $job->status instanceof JobStatus ? $job->status : JobStatus::Pending;

        return [
            'id' => $job->id,
            'uuid' => $job->uuid,
            'avatar_url' => ApiUserFormatter::publicAvatarUrl($job->customer?->avatar ?? null),
            'primary_label' => $job->title ?? '#'.$job->id,
            'secondary_line' => trim(($job->customer?->name ?? '—').' · '.($job->service?->name ?? '—')),
            'customer' => ['id' => $job->customer_id, 'name' => $job->customer?->name],
            'artisan' => ['id' => $job->artisan_id, 'name' => $job->artisan?->name],
            'artisan_profile_id' => $job->artisan?->artisanProfile?->id,
            'assigned' => $job->artisan_id !== null,
            'service' => ['name' => $job->service?->name],
            'service_category' => ['name' => $job->serviceCategory?->name],
            'state_label' => $job->state?->name ?? $job->lga?->name,
            'scheduled_summary' => $this->scheduledSummary($job),
            'status' => $status->value,
            'status_label' => str_replace('_', ' ', $status->value),
            'publication_status' => $job->publication_status instanceof JobPublicationStatus
                ? $job->publication_status->value : (string) $job->publication_status,
            'created_at' => optional($job->created_at)->toIso8601String(),
            'updated_at' => optional($job->updated_at)->toIso8601String(),
            'has_open_sos' => $job->openSosAlert !== null,
            'open_sos_started_at' => optional($job->openSosAlert?->started_at)->toIso8601String(),
            'has_recurring_booking' => $job->sourceRecurringPlan !== null,
            'recurring_plan_uuid' => $job->sourceRecurringPlan?->uuid,
        ];
    }

    private function scheduledSummary(Job $job): ?string
    {
        try {
            if ($job->scheduled_at) {
                /** @phpstan-ignore-next-line */
                return CarbonImmutable::parse((string) $job->scheduled_at)->timezone(config('app.timezone'))->format('M j, Y g:i A');
            }
            $d = $job->scheduled_date;
            $time = $job->scheduled_time;
            if ($d !== null && $time !== null) {
                $dateStr = $d instanceof \DateTimeInterface ? $d->format('Y-m-d') : (string) $d;

                return CarbonImmutable::parse($dateStr.' '.(string) $time)->timezone(config('app.timezone'))->format('M j, Y g:i A');
            }
            if ($d !== null) {
                return CarbonImmutable::parse($d instanceof \DateTimeInterface ? $d->format('Y-m-d') : (string) $d)
                    ->format('M j, Y');
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }
}
