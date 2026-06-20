<?php

namespace App\Services\Notifications;

use App\Models\RecurringPlan;
use App\Models\User;
use App\Notifications\Recurring\RecurringPlanAcceptedByArtisanNotification;
use App\Notifications\Recurring\RecurringPlanDeclinedNotification;
use App\Notifications\Recurring\RecurringPlanOfferNotification;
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
}
