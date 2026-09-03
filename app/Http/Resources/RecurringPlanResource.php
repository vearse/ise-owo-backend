<?php

namespace App\Http\Resources;

use App\Enums\RecurringOccurrenceStatus;
use App\Enums\RecurringPlanStatus;
use App\Enums\UserType;
use App\Models\RecurringPlan;
use App\Services\Recurring\RecurringDateCalculator;
use App\Services\Recurring\RecurringOccurrenceWindowService;
use App\Services\Recurring\RecurringPlanDispatchService;
use App\Services\Recurring\RecurringPlanService;
use App\Support\ApiUserFormatter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RecurringPlan */
class RecurringPlanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $serviceName = $this->relationLoaded('service') ? $this->service?->name : null;
        $serviceCategoryName = null;
        if ($this->relationLoaded('service') && $this->service) {
            $this->service->loadMissing('category');
            $serviceCategoryName = $this->service->category?->name;
        }

        $artisan = $this->relationLoaded('preferredArtisan') ? $this->preferredArtisan : null;

        $occurrences = $this->relationLoaded('occurrences') ? $this->occurrences : collect();
        $viewer = $request->user();
        $isCustomerView = $viewer && $viewer->user_type === UserType::User;
        $hideOccurrences = $this->status === RecurringPlanStatus::PendingArtisan && $isCustomerView;

        $upcomingOccurrences = $hideOccurrences
            ? collect()
            : $occurrences
                ->filter(fn ($o) => in_array($o->status, [
                    RecurringOccurrenceStatus::PendingConfirmation,
                    RecurringOccurrenceStatus::Confirmed,
                    RecurringOccurrenceStatus::AwaitingCustomerCompletion,
                ], true))
                ->sortByDesc('scheduled_for')
                ->values()
                ->take(2);

        $previewOccurrenceDates = $this->status === RecurringPlanStatus::PendingArtisan
            ? collect(app(RecurringDateCalculator::class)->upcomingDates($this->resource, Carbon::today(), 2))
                ->map(fn (Carbon $d) => [
                    'iso' => $d->format('Y-m-d'),
                    'label' => $d->format('D M j'),
                ])
                ->values()
                ->all()
            : [];

        $nextOccurrence = $hideOccurrences
            ? null
            : $occurrences
                ->where('status', RecurringOccurrenceStatus::PendingConfirmation)
                ->sortBy('scheduled_for')
                ->first();

        $monthStart = Carbon::today()->startOfMonth();
        $monthEnd = Carbon::today()->endOfMonth();
        $completedThisMonth = $occurrences
            ->where('status', RecurringOccurrenceStatus::Completed)
            ->filter(fn ($o) => $o->scheduled_for && $o->scheduled_for->between($monthStart, $monthEnd))
            ->count();

        $completedTotal = $occurrences
            ->where('status', RecurringOccurrenceStatus::Completed)
            ->count();

        $scheduleTotal = $occurrences
            ->whereIn('status', [
                RecurringOccurrenceStatus::Completed,
                RecurringOccurrenceStatus::PendingConfirmation,
                RecurringOccurrenceStatus::Confirmed,
                RecurringOccurrenceStatus::Skipped,
            ])
            ->count();

        $targetThisMonth = app(RecurringDateCalculator::class)
            ->countOccurrencesBetween($this->resource, $monthStart, $monthEnd);

        $monthlySpend = app(RecurringPlanService::class)->computeMonthlySummaryAmount($this->resource);
        $schedulePermissions = app(RecurringPlanService::class)->scheduleActionPermissions($this->resource);

        $pendingDispatchState = $isCustomerView && $this->status === RecurringPlanStatus::PendingArtisan
            ? app(RecurringPlanDispatchService::class)->customerPendingDispatchState($this->resource)
            : [
                'artisan_declined' => false,
                'finding_replacement' => false,
                'can_redispatch' => false,
                'declined_artisan_name' => null,
            ];

        $windowService = app(RecurringOccurrenceWindowService::class);
        $activeVisitOccurrence = $hideOccurrences
            ? null
            : $occurrences
                ->filter(fn ($o) => in_array($o->status, [
                    RecurringOccurrenceStatus::PendingConfirmation,
                    RecurringOccurrenceStatus::Confirmed,
                    RecurringOccurrenceStatus::AwaitingCustomerCompletion,
                ], true))
                ->sortBy('scheduled_for')
                ->first(function ($o) use ($windowService): bool {
                    $o->setRelation('plan', $this->resource);

                    return $windowService->visitOutcomeWindow($o, $this->resource)['in_outcome_window'];
                });

        if ($activeVisitOccurrence) {
            $activeVisitOccurrence->loadMissing('job');
        }

        $activeVisitFlags = $activeVisitOccurrence instanceof \App\Models\RecurringOccurrence
            ? $windowService->actionFlags($activeVisitOccurrence, $this->resource)
            : [];

        return [
            'uuid' => $this->uuid,
            'status' => $this->status?->value,
            'status_label' => $this->status?->value === RecurringPlanStatus::PendingArtisan->value
                ? 'Pending'
                : $this->status?->label(),
            'frequency' => $this->frequency?->value,
            'frequency_label' => $this->frequency?->label(),
            'days_of_week' => $this->days_of_week,
            'biweekly_week1_days' => $this->biweekly_week1_days,
            'biweekly_week2_days' => $this->biweekly_week2_days,
            'day_of_month' => $this->day_of_month,
            'days_of_month' => $this->days_of_month,
            'preferred_time' => is_string($this->preferred_time)
                ? substr($this->preferred_time, 0, 5)
                : $this->preferred_time,
            'remind_before_days' => (int) $this->remind_before_days,
            'auto_confirm' => (bool) $this->auto_confirm,
            'allow_artisan_replacement' => (bool) $this->allow_artisan_replacement,
            'auto_payment' => (bool) $this->auto_payment,
            'billing_frequency' => $this->billing_frequency?->value,
            'billing_frequency_label' => $this->billing_frequency?->label(),
            'billing_amount' => $this->billing_amount,
            'current_billing_period' => $this->whenLoaded('billingPeriods', function () {
                $period = $this->billingPeriods->first();
                if (! $period) {
                    return null;
                }

                return [
                    'id' => $period->id,
                    'period_start' => $period->period_start?->format('Y-m-d'),
                    'period_end' => $period->period_end?->format('Y-m-d'),
                    'period_start_label' => $period->period_start?->format('M j, Y'),
                    'period_end_label' => $period->period_end?->format('M j, Y'),
                    'total_amount' => $period->total_amount,
                    'booking_fee' => $period->booking_fee,
                    'payment_status' => $period->payment_status?->value,
                    'billing_frequency' => $this->billing_frequency?->value,
                ];
            }),
            'current_billing_period' => $this->whenLoaded('billingPeriods', function () {
                $period = $this->billingPeriods->first();
                if (! $period) {
                    return null;
                }

                return [
                    'id' => $period->id,
                    'period_start' => $period->period_start?->format('Y-m-d'),
                    'period_end' => $period->period_end?->format('Y-m-d'),
                    'period_start_label' => $period->period_start?->format('M j, Y'),
                    'period_end_label' => $period->period_end?->format('M j, Y'),
                    'total_amount' => $period->total_amount,
                    'booking_fee' => $period->booking_fee,
                    'payment_status' => $period->payment_status?->value,
                    'billing_frequency' => $this->billing_frequency?->value,
                ];
            }),
            'agreed_price' => $this->agreed_price,
            'next_occurrence_date' => $this->next_occurrence_date?->format('Y-m-d'),
            'next_occurrence_label' => $hideOccurrences
                ? null
                : ($nextOccurrence?->scheduled_for?->format('M j, Y') ?? $this->next_occurrence_date?->format('M j, Y')),
            'service_name' => $serviceName,
            'service_category_name' => $serviceCategoryName,
            'service_id' => $this->service_id,
            'original_job_uuid' => $this->whenLoaded('originalJob', fn () => $this->originalJob?->uuid),
            'original_job' => $this->whenLoaded('originalJob', function () {
                if (! $this->originalJob) {
                    return null;
                }

                $job = $this->originalJob;
                $job->loadMissing(['media', 'servicePackage', 'serviceCategory']);

                return [
                    'uuid' => $job->uuid,
                    'title' => $job->title,
                    'description' => $job->description,
                    'duration_hours' => $job->duration_hours,
                    'service_category_name' => $job->serviceCategory?->name,
                    'service_package' => $job->servicePackage ? [
                        'name' => $job->servicePackage->name,
                        'description' => $job->servicePackage->description,
                    ] : null,
                    'media' => $job->relationLoaded('media')
                        ? $job->media->map(fn ($m) => [
                            'id' => $m->id,
                            'url' => $m->url(),
                            'sort_order' => $m->sort_order,
                        ])->values()
                        : [],
                ];
            }),
            'preferred_artisan' => $artisan ? [
                'id' => $artisan->id,
                'name' => $artisan->name,
                'avatar' => ($artisan->relationLoaded('artisanProfile')
                    ? $artisan->artisanProfile?->displayAvatarUrl()
                    : null) ?? ApiUserFormatter::publicAvatarUrl($artisan->avatar),
                'phone' => $artisan->phone,
            ] : null,
            'customer' => $this->whenLoaded('customer', fn () => $this->customer ? [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                'avatar' => ApiUserFormatter::publicAvatarUrl($this->customer->avatar),
                'phone' => $this->customer->phone,
            ] : null),
            'monthly_spend' => $monthlySpend,
            'completed_occurrences_this_month' => $completedThisMonth,
            'completed_occurrences_count' => $completedTotal,
            'schedule_occurrences_total' => max($scheduleTotal, (int) $this->total_occurrences),
            'target_occurrences_this_month' => $targetThisMonth,
            'progress_percent' => $targetThisMonth > 0
                ? (int) round(($completedThisMonth / $targetThisMonth) * 100)
                : 0,
            'total_occurrences' => (int) $this->total_occurrences,
            'occurrences_count' => $hideOccurrences ? 0 : $occurrences->count(),
            'anchor_date' => $this->anchor_date?->format('Y-m-d'),
            'start_date_label' => $this->anchor_date?->format('M Y'),
            'created_at' => $this->created_at?->toIso8601String(),
            'stopped_reason' => $this->stopped_reason,
            'stop_requested_at' => $this->stop_requested_at?->toIso8601String(),
            'stop_request_note' => $this->stop_request_note,
            'has_pending_stop_request' => $this->stop_requested_at !== null
                && $this->status === RecurringPlanStatus::Active,
            ...$schedulePermissions,
            'occurrences' => $hideOccurrences
                ? []
                : RecurringOccurrenceResource::collection($this->whenLoaded('occurrences')),
            'upcoming_occurrences' => RecurringOccurrenceResource::collection(
                $upcomingOccurrences->each(fn ($o) => $o->setRelation('plan', $this->resource))
            ),
            'preview_occurrence_dates' => $previewOccurrenceDates,
            'has_active_visit_window' => $activeVisitOccurrence !== null,
            'active_visit_occurrence' => $activeVisitOccurrence
                ? (new RecurringOccurrenceResource($activeVisitOccurrence))->resolve($request)
                : null,
            'active_visit_job_uuid' => $activeVisitOccurrence?->job?->uuid,
            'can_contact_counterparty' => (bool) ($activeVisitFlags['can_contact'] ?? false),
            'artisan_declined' => (bool) ($pendingDispatchState['artisan_declined'] ?? false),
            'finding_replacement_artisan' => (bool) ($pendingDispatchState['finding_replacement'] ?? false),
            'can_redispatch' => (bool) ($pendingDispatchState['can_redispatch'] ?? false),
            'declined_artisan_name' => $pendingDispatchState['declined_artisan_name'] ?? null,
        ];
    }
}
