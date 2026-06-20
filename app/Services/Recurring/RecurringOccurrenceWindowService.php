<?php

namespace App\Services\Recurring;

use App\Enums\RecurringOccurrenceStatus;
use App\Models\RecurringOccurrence;
use App\Models\RecurringPlan;
use Carbon\Carbon;

class RecurringOccurrenceWindowService
{
    public function scheduledAt(RecurringOccurrence $occurrence, RecurringPlan $plan): Carbon
    {
        $time = is_string($plan->preferred_time)
            ? substr($plan->preferred_time, 0, 5)
            : Carbon::parse($plan->preferred_time)->format('H:i');

        return Carbon::parse($occurrence->scheduled_for->format('Y-m-d').' '.$time);
    }

    /**
     * @return array{
     *   can_customer_break: bool,
     *   can_customer_confirm_complete: bool,
     *   can_customer_confirm_past: bool,
     *   can_artisan_mark_unavailable: bool,
     *   can_artisan_mark_complete: bool,
     *   in_confirm_window: bool,
     *   in_unavailable_window: bool,
     *   is_past: bool
     * }
     */
    public function actionFlags(RecurringOccurrence $occurrence, RecurringPlan $plan): array
    {
        $scheduledAt = $this->scheduledAt($occurrence, $plan);
        $now = now();
        $confirmOpensAt = $scheduledAt->copy()->subHours(3);
        $unavailableOpensAt = $scheduledAt->copy()->subDay();
        $endOfDay = $scheduledAt->copy()->endOfDay();

        $inConfirmWindow = $now->gte($confirmOpensAt) && $now->lte($endOfDay);
        $inUnavailableWindow = $now->gte($unavailableOpensAt) && $now->lt($confirmOpensAt);
        $isPast = $now->gt($endOfDay);

        $status = $occurrence->status;
        $breakableStatuses = [
            RecurringOccurrenceStatus::PendingConfirmation,
            RecurringOccurrenceStatus::Confirmed,
        ];
        $unavailableStatuses = [
            RecurringOccurrenceStatus::PendingConfirmation,
            RecurringOccurrenceStatus::Confirmed,
        ];

        return [
            'can_customer_break' => in_array($status, $breakableStatuses, true)
                && $now->lt($confirmOpensAt),
            'can_customer_confirm_complete' => in_array($status, [
                RecurringOccurrenceStatus::Confirmed,
                RecurringOccurrenceStatus::AwaitingCustomerCompletion,
            ], true) && ($inConfirmWindow || $isPast),
            'can_customer_confirm_past' => $isPast
                && in_array($status, [
                    RecurringOccurrenceStatus::Confirmed,
                    RecurringOccurrenceStatus::AwaitingCustomerCompletion,
                ], true),
            'can_artisan_mark_unavailable' => in_array($status, $unavailableStatuses, true)
                && $inUnavailableWindow,
            'can_artisan_mark_complete' => in_array($status, [
                RecurringOccurrenceStatus::Confirmed,
            ], true) && $inConfirmWindow && $occurrence->job_id !== null,
            'in_confirm_window' => $inConfirmWindow,
            'in_unavailable_window' => $inUnavailableWindow,
            'is_past' => $isPast,
        ];
    }
}
