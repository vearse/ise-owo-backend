<?php

namespace App\Services\Notifications;

use App\Models\RecurringOccurrence;
use App\Models\RecurringPlan;
use App\Models\User;
use App\Notifications\Recurring\RecurringOccurrenceAutoBookedNotification;
use App\Notifications\Recurring\RecurringOccurrenceAwaitingCustomerNotification;
use App\Notifications\Recurring\RecurringOccurrenceBreakNotification;
use App\Notifications\Recurring\RecurringOccurrenceCompletedByCustomerNotification;
use App\Notifications\Recurring\RecurringOccurrenceNotSatisfiedNotification;
use App\Notifications\Recurring\RecurringOccurrenceUnavailableNotification;
use App\Notifications\Recurring\RecurringOccurrenceVisitMissedNotification;
use App\Notifications\Recurring\RecurringPlanAcceptedByArtisanNotification;
use App\Notifications\Recurring\RecurringPlanDeclinedNotification;
use App\Notifications\Recurring\RecurringPlanOfferNotification;
use App\Notifications\Recurring\RecurringPlanStopRequestedNotification;
use App\Notifications\Recurring\RecurringPlanStoppedByArtisanNotification;
use Illuminate\Support\Facades\Notification;

class RecurringPlanNotifier
{
    /**
     * @param  list<int>  $artisanUserIds
     */
    public function notifyArtisansPlanOffered(RecurringPlan $plan, array $artisanUserIds): void
    {
        if ($artisanUserIds === []) {
            return;
        }

        $users = User::query()->whereIn('id', $artisanUserIds)->get();
        Notification::send($users, new RecurringPlanOfferNotification($plan));
    }

    public function notifyCustomerPlanAccepted(RecurringPlan $plan): void
    {
        $plan->loadMissing('customer');
        if (! $plan->customer) {
            return;
        }

        $plan->customer->notify(new RecurringPlanAcceptedByArtisanNotification($plan));
    }

    public function notifyCustomerPlanDeclined(RecurringPlan $plan): void
    {
        $plan->loadMissing('customer');
        if (! $plan->customer) {
            return;
        }

        $plan->customer->notify(new RecurringPlanDeclinedNotification($plan));
    }

    public function notifyCustomerPlanStopped(RecurringPlan $plan): void
    {
        $plan->loadMissing('customer');
        if (! $plan->customer) {
            return;
        }

        $plan->customer->notify(new RecurringPlanStoppedByArtisanNotification($plan));
    }

    public function notifyCustomerStopRequested(RecurringPlan $plan): void
    {
        $plan->loadMissing('customer');
        if (! $plan->customer) {
            return;
        }

        $plan->customer->notify(new RecurringPlanStopRequestedNotification($plan));
    }

    public function notifyCustomerOccurrenceAwaitingConfirmation(RecurringOccurrence $occurrence): void
    {
        $occurrence->loadMissing('plan.customer');
        if (! $occurrence->plan?->customer) {
            return;
        }

        $occurrence->plan->customer->notify(new RecurringOccurrenceAwaitingCustomerNotification($occurrence));
    }

    public function notifyArtisanOccurrenceCompleted(RecurringOccurrence $occurrence, RecurringPlan $plan): void
    {
        $plan->loadMissing('preferredArtisan');
        if (! $plan->preferredArtisan) {
            return;
        }

        $plan->preferredArtisan->notify(new RecurringOccurrenceCompletedByCustomerNotification($occurrence, $plan));
    }

    public function notifyCustomerOccurrenceAutoBooked(RecurringOccurrence $occurrence): void
    {
        $occurrence->loadMissing('plan.customer');
        if (! $occurrence->plan?->customer) {
            return;
        }

        $occurrence->plan->customer->notify(new RecurringOccurrenceAutoBookedNotification($occurrence));
    }

    public function notifyArtisanOccurrenceBreak(RecurringOccurrence $occurrence): void
    {
        $occurrence->loadMissing('plan.preferredArtisan');
        if (! $occurrence->plan?->preferredArtisan) {
            return;
        }

        $occurrence->plan->preferredArtisan->notify(new RecurringOccurrenceBreakNotification($occurrence));
    }

    public function notifyCustomerOccurrenceUnavailable(RecurringOccurrence $occurrence): void
    {
        $occurrence->loadMissing('plan.customer');
        if (! $occurrence->plan?->customer) {
            return;
        }

        $occurrence->plan->customer->notify(new RecurringOccurrenceUnavailableNotification($occurrence));
    }

    public function notifyCustomerOccurrenceVisitMissed(RecurringOccurrence $occurrence): void
    {
        $occurrence->loadMissing('plan.customer');
        if (! $occurrence->plan?->customer) {
            return;
        }

        $occurrence->plan->customer->notify(new RecurringOccurrenceVisitMissedNotification($occurrence));
    }

    public function notifyArtisanOccurrenceNotSatisfied(RecurringOccurrence $occurrence, RecurringPlan $plan): void
    {
        $plan->loadMissing('preferredArtisan');
        if (! $plan->preferredArtisan) {
            return;
        }

        $plan->preferredArtisan->notify(new RecurringOccurrenceNotSatisfiedNotification($occurrence, $plan));
    }
}
