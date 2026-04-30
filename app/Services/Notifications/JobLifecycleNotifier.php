<?php

namespace App\Services\Notifications;

use App\Models\Job;
use App\Models\User;
use App\Notifications\Job\JobAcceptedByArtisanNotification;
use App\Notifications\Job\JobArtisanArrivedNotification;
use App\Notifications\Job\JobCompletedByArtisanNotification;
use App\Notifications\Job\JobCompletedByCustomerNotification;
use App\Notifications\Job\JobOfferDispatchedNotification;
use App\Notifications\Job\JobOnTheWayNotification;

class JobLifecycleNotifier
{
    /**
     * @param  list<int>  $artisanUserIds
     */
    public function notifyArtisansDispatchOffered(Job $job, array $artisanUserIds): void
    {
        foreach ($artisanUserIds as $uid) {
            $user = User::query()->find((int) $uid);
            if ($user) {
                $user->notify(new JobOfferDispatchedNotification($job));
            }
        }
    }

    public function notifyCustomerArtisanAccepted(Job $job): void
    {
        $customer = $job->customer;
        if ($customer) {
            $customer->notify(new JobAcceptedByArtisanNotification($job));
        }
    }

    public function notifyCustomerOnTheWay(Job $job): void
    {
        $customer = $job->customer;
        if ($customer) {
            $customer->notify(new JobOnTheWayNotification($job));
        }
    }

    public function notifyCustomerArtisanArrived(Job $job): void
    {
        $customer = $job->customer;
        if ($customer) {
            $customer->notify(new JobArtisanArrivedNotification($job));
        }
    }

    public function notifyArtisanJobCompletedByCustomer(Job $job): void
    {
        $artisan = $job->artisan;
        if ($artisan) {
            $artisan->notify(new JobCompletedByCustomerNotification($job));
        }
    }

    public function notifyCustomerJobCompletedByArtisan(Job $job): void
    {
        $customer = $job->customer;
        if ($customer) {
            $customer->notify(new JobCompletedByArtisanNotification($job));
        }
    }
}
