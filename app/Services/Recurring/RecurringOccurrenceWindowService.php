<?php

namespace App\Services\Recurring;

use App\Enums\RecurringOccurrenceStatus;
use App\Models\RecurringOccurrence;
use App\Models\RecurringPlan;
use Carbon\Carbon;

class RecurringOccurrenceWindowService
{
    public const OUTCOME_WINDOW_HOURS_AFTER = 6;

    public const OUTCOME_WINDOW_HOURS_BEFORE = 3;

    public function scheduledAt(RecurringOccurrence $occurrence, RecurringPlan $plan): Carbon
    {
        $time = is_string($plan->preferred_time)
            ? substr($plan->preferred_time, 0, 5)
            : Carbon::parse($plan->preferred_time)->format('H:i');

        return Carbon::parse($occurrence->scheduled_for->format('Y-m-d').' '.$time);
    }

    /**
     * @return array{
     *   opens_at: Carbon,
     *   closes_at: Carbon,
     *   in_outcome_window: bool,
     *   before_outcome_window: bool,
     *   after_outcome_window: bool
     * }
     */
    public function visitOutcomeWindow(RecurringOccurrence $occurrence, RecurringPlan $plan): array
    {
        $scheduledAt = $this->scheduledAt($occurrence, $plan);
        $now = now();
        $opensAt = $scheduledAt->copy()->subHours(self::OUTCOME_WINDOW_HOURS_BEFORE);
        $closesAt = $scheduledAt->copy()->addHours(self::OUTCOME_WINDOW_HOURS_AFTER);

        return [
            'opens_at' => $opensAt,
            'closes_at' => $closesAt,
            'in_outcome_window' => $now->gte($opensAt) && $now->lte($closesAt),
            'before_outcome_window' => $now->lt($opensAt),
            'after_outcome_window' => $now->gt($closesAt),
        ];
    }

    /**
     * @return array{
     *   can_customer_break: bool,
     *   can_customer_confirm_complete: bool,
     *   can_customer_report_not_satisfied: bool,
     *   can_artisan_mark_unavailable: bool,
     *   can_artisan_mark_complete: bool,
     *   can_artisan_report_visit_missed: bool,
     *   in_confirm_window: bool,
     *   in_unavailable_window: bool,
     *   is_past: bool,
     *   visit_outcome_window_open: bool,
     *   visit_outcome_window_closed: bool,
     *   is_booked: bool,
     *   is_same_day: bool,
     *   can_book_now: bool,
     *   can_contact: bool
     * }
     */
    public function actionFlags(RecurringOccurrence $occurrence, RecurringPlan $plan): array
    {
        $scheduledAt = $this->scheduledAt($occurrence, $plan);
        $now = now();
        $outcome = $this->visitOutcomeWindow($occurrence, $plan);
        $confirmOpensAt = $outcome['opens_at'];
        $inOutcomeWindow = $outcome['in_outcome_window'];
        $unavailableOpensAt = $scheduledAt->copy()->subDay();
        $hasAssignedArtisan = (bool) $plan->preferred_artisan_id;
        $isBooked = (bool) $occurrence->job_id;
        $isSameDay = $now->toDateString() === $occurrence->scheduled_for->format('Y-m-d');

        $inUnavailableWindow = $now->gte($unavailableOpensAt) && $now->lt($confirmOpensAt);

        $status = $occurrence->status;
        $breakableStatuses = [
            RecurringOccurrenceStatus::PendingConfirmation,
            RecurringOccurrenceStatus::Confirmed,
        ];
        $unavailableStatuses = [
            RecurringOccurrenceStatus::PendingConfirmation,
            RecurringOccurrenceStatus::Confirmed,
        ];
        $customerOutcomeStatuses = [
            RecurringOccurrenceStatus::PendingConfirmation,
            RecurringOccurrenceStatus::Confirmed,
            RecurringOccurrenceStatus::AwaitingCustomerCompletion,
        ];
        $artisanOutcomeStatuses = [
            RecurringOccurrenceStatus::PendingConfirmation,
            RecurringOccurrenceStatus::Confirmed,
        ];

        return [
            'can_customer_break' => in_array($status, $breakableStatuses, true)
                && $now->lt($confirmOpensAt),
            'can_customer_confirm_complete' => in_array($status, $customerOutcomeStatuses, true)
                && $inOutcomeWindow
                && $hasAssignedArtisan
                && $isBooked,
            'can_customer_report_not_satisfied' => in_array($status, $customerOutcomeStatuses, true)
                && $inOutcomeWindow
                && $hasAssignedArtisan
                && $isBooked,
            'can_artisan_mark_unavailable' => in_array($status, $unavailableStatuses, true)
                && $inUnavailableWindow,
            'can_artisan_mark_complete' => in_array($status, $artisanOutcomeStatuses, true)
                && $inOutcomeWindow
                && $hasAssignedArtisan
                && $isBooked,
            'can_artisan_report_visit_missed' => in_array($status, $artisanOutcomeStatuses, true)
                && $inOutcomeWindow
                && $hasAssignedArtisan
                && $isBooked,
            'in_confirm_window' => $inOutcomeWindow,
            'in_unavailable_window' => $inUnavailableWindow,
            'is_past' => $outcome['after_outcome_window'],
            'visit_outcome_window_open' => $inOutcomeWindow,
            'visit_outcome_window_closed' => $outcome['after_outcome_window'],
            'is_booked' => $isBooked,
            'is_same_day' => $isSameDay,
            'can_book_now' => $status === RecurringOccurrenceStatus::PendingConfirmation
                && ! $isBooked
                && $inOutcomeWindow
                && $hasAssignedArtisan,
            'can_contact' => $isBooked && $inOutcomeWindow && $hasAssignedArtisan,
        ];
    }
}
