<?php

namespace App\Http\Resources;

use App\Enums\RecurringOccurrenceStatus;
use App\Enums\RecurringPlanStatus;
use App\Models\RecurringPlan;
use App\Services\Recurring\RecurringDateCalculator;
use App\Services\Recurring\RecurringPlanService;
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
        $artisan = $this->relationLoaded('preferredArtisan') ? $this->preferredArtisan : null;

        $occurrences = $this->relationLoaded('occurrences') ? $this->occurrences : collect();

        $nextOccurrence = $occurrences
            ->where('status', RecurringOccurrenceStatus::PendingConfirmation)
            ->sortBy('scheduled_for')
            ->first();

        $monthStart = Carbon::today()->startOfMonth();
        $monthEnd = Carbon::today()->endOfMonth();
        $completedThisMonth = $occurrences
            ->where('status', RecurringOccurrenceStatus::Completed)
            ->filter(fn ($o) => $o->scheduled_for && $o->scheduled_for->between($monthStart, $monthEnd))
            ->count();

        $targetThisMonth = app(RecurringDateCalculator::class)
            ->countOccurrencesBetween($this->resource, $monthStart, $monthEnd);

        $monthlySpend = app(RecurringPlanService::class)->computeMonthlySummaryAmount($this->resource);

        return [
            'uuid' => $this->uuid,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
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
            'agreed_price' => $this->agreed_price,
            'next_occurrence_date' => $this->next_occurrence_date?->format('Y-m-d'),
            'next_occurrence_label' => $nextOccurrence?->scheduled_for?->format('M j') ?? $this->next_occurrence_date?->format('M j'),
            'service_name' => $serviceName,
            'service_id' => $this->service_id,
            'original_job_uuid' => $this->whenLoaded('originalJob', fn () => $this->originalJob?->uuid),
            'preferred_artisan' => $artisan ? [
                'id' => $artisan->id,
                'name' => $artisan->name,
                'avatar' => $artisan->avatar,
            ] : null,
            'customer' => $this->whenLoaded('customer', fn () => $this->customer ? [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                'avatar' => $this->customer->avatar,
            ] : null),
            'monthly_spend' => $monthlySpend,
            'completed_occurrences_this_month' => $completedThisMonth,
            'target_occurrences_this_month' => $targetThisMonth,
            'progress_percent' => $targetThisMonth > 0
                ? (int) round(($completedThisMonth / $targetThisMonth) * 100)
                : 0,
            'total_occurrences' => (int) $this->total_occurrences,
            'anchor_date' => $this->anchor_date?->format('Y-m-d'),
            'created_at' => $this->created_at?->toIso8601String(),
            'occurrences' => RecurringOccurrenceResource::collection($this->whenLoaded('occurrences')),
        ];
    }
}
