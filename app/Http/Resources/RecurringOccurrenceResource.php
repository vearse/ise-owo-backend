<?php

namespace App\Http\Resources;

use App\Models\RecurringOccurrence;
use App\Models\RecurringPlan;
use App\Services\Recurring\RecurringOccurrenceWindowService;
use App\Services\Recurring\RecurringPlanService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RecurringOccurrence */
class RecurringOccurrenceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $plan = $this->relationLoaded('plan') ? $this->plan : null;
        $windowFlags = $plan instanceof RecurringPlan
            ? app(RecurringOccurrenceWindowService::class)->actionFlags($this->resource, $plan)
            : [];

        $schedulePermissions = $plan instanceof RecurringPlan
            ? app(RecurringPlanService::class)->scheduleActionPermissions($plan)
            : [];

        $canBreak = ($windowFlags['can_customer_break'] ?? false)
            && ($schedulePermissions['can_break_occurrence'] ?? true)
            && ! ($schedulePermissions['schedule_actions_locked'] ?? false);

        $canUnavailable = ($windowFlags['can_artisan_mark_unavailable'] ?? false)
            && ($schedulePermissions['can_mark_unavailable'] ?? true)
            && ! ($schedulePermissions['schedule_actions_locked'] ?? false);

        $scheduledTimeLabel = $plan instanceof RecurringPlan
            ? self::formatPreferredTimeLabel($plan->preferred_time)
            : null;
        $scheduledForLabel = $this->scheduled_for?->format('D M j');
        if ($scheduledForLabel && $scheduledTimeLabel) {
            $scheduledForLabel .= ' · '.$scheduledTimeLabel;
        }

        return [
            'id' => $this->id,
            'scheduled_for' => $this->scheduled_for?->format('Y-m-d'),
            'scheduled_for_label' => $scheduledForLabel,
            'scheduled_time_label' => $scheduledTimeLabel,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'notification_sent_at' => $this->notification_sent_at?->toIso8601String(),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'artisan_marked_complete_at' => $this->artisan_marked_complete_at?->toIso8601String(),
            'auto_confirmed' => (bool) $this->auto_confirmed,
            'job_uuid' => $this->whenLoaded('job', fn () => $this->job?->uuid),
            'job_status' => $this->whenLoaded('job', fn () => $this->job?->status?->value),
            'agreed_price' => $plan?->agreed_price,
            'assigned_artisan_name' => $plan?->relationLoaded('preferredArtisan')
                ? $plan->preferredArtisan?->name
                : null,
            'can_break' => $canBreak,
            'can_confirm_complete' => $windowFlags['can_customer_confirm_complete'] ?? false,
            'can_report_not_satisfied' => $windowFlags['can_customer_report_not_satisfied'] ?? false,
            'can_mark_unavailable' => $canUnavailable,
            'can_mark_complete' => $windowFlags['can_artisan_mark_complete'] ?? false,
            'can_report_visit_missed' => $windowFlags['can_artisan_report_visit_missed'] ?? false,
            'in_confirm_window' => $windowFlags['in_confirm_window'] ?? false,
            'visit_outcome_window_open' => $windowFlags['visit_outcome_window_open'] ?? false,
            'visit_outcome_window_closed' => $windowFlags['visit_outcome_window_closed'] ?? false,
            'is_past' => $windowFlags['is_past'] ?? false,
            'is_booked' => $windowFlags['is_booked'] ?? false,
            'is_same_day' => $windowFlags['is_same_day'] ?? false,
            'can_book_now' => $windowFlags['can_book_now'] ?? false,
            'can_contact' => $windowFlags['can_contact'] ?? false,
        ];
    }

    private static function formatPreferredTimeLabel(mixed $preferredTime): ?string
    {
        if (! is_string($preferredTime) || trim($preferredTime) === '') {
            return null;
        }

        $time = substr($preferredTime, 0, 5);

        try {
            return Carbon::createFromFormat('H:i', $time)->format('g:i A');
        } catch (\Throwable) {
            return $time;
        }
    }
}
