<?php

namespace App\Services\Notifications;

use App\Enums\CancellationParty;
use App\Models\Job;
use App\Models\JobDispatch;
use App\Models\JobReview;
use App\Models\User;
use App\Models\UserSetting;
use App\Notifications\Job\JobAcceptedByArtisanNotification;
use App\Notifications\Job\JobArtisanArrivedNotification;
use App\Notifications\Job\JobCancelledNotification;
use App\Notifications\Job\JobCompletedByAdminNotification;
use App\Notifications\Job\JobCompletedByArtisanNotification;
use App\Notifications\Job\JobCompletedByCustomerNotification;
use App\Notifications\Job\JobCounterOfferReceivedNotification;
use App\Notifications\Job\JobHandshakeAcceptedNotification;
use App\Notifications\Job\JobHandshakeProposedNotification;
use App\Notifications\Job\JobHandshakeRejectedNotification;
use App\Notifications\Job\JobInProgressArtisanNotification;
use App\Notifications\Job\JobOfferDispatchedNotification;
use App\Notifications\Job\JobOnTheWayNotification;
use App\Notifications\Job\JobRedispatchedArtisanNotification;
use App\Notifications\Job\JobReviewSubmittedNotification;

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
                NotificationTopicGate::notify(
                    $user,
                    UserSetting::NOTIFICATION_QUOTES_OFFERS,
                    new JobOfferDispatchedNotification($job),
                );
            }
        }
    }

    public function notifyCustomerArtisanAccepted(Job $job): void
    {
        $customer = $job->customer;
        if ($customer) {
            NotificationTopicGate::notify(
                $customer,
                UserSetting::NOTIFICATION_JOB_LIFECYCLE,
                new JobAcceptedByArtisanNotification($job),
            );
        }
    }

    public function notifyCustomerCounterOfferReceived(Job $job, JobDispatch $dispatch, User $artisan): void
    {
        $customer = $job->customer;
        if ($customer) {
            NotificationTopicGate::notify(
                $customer,
                UserSetting::NOTIFICATION_QUOTES_OFFERS,
                new JobCounterOfferReceivedNotification($job, $dispatch, $artisan),
            );
        }
    }

    public function notifyCustomerOnTheWay(Job $job): void
    {
        $customer = $job->customer;
        if ($customer) {
            NotificationTopicGate::notify(
                $customer,
                UserSetting::NOTIFICATION_JOB_LIFECYCLE,
                new JobOnTheWayNotification($job),
            );
        }
    }

    public function notifyCustomerArtisanArrived(Job $job): void
    {
        $customer = $job->customer;
        if ($customer) {
            NotificationTopicGate::notify(
                $customer,
                UserSetting::NOTIFICATION_JOB_LIFECYCLE,
                new JobArtisanArrivedNotification($job),
            );
        }
    }

    public function notifyArtisanJobCompletedByCustomer(Job $job): void
    {
        $artisan = $job->artisan;
        if ($artisan) {
            NotificationTopicGate::notify(
                $artisan,
                UserSetting::NOTIFICATION_JOB_LIFECYCLE,
                new JobCompletedByCustomerNotification($job),
            );
        }
    }

    public function notifyCustomerJobCompletedByArtisan(Job $job): void
    {
        $customer = $job->customer;
        if ($customer) {
            NotificationTopicGate::notify(
                $customer,
                UserSetting::NOTIFICATION_JOB_LIFECYCLE,
                new JobCompletedByArtisanNotification($job),
            );
        }
    }

    public function notifyPartiesJobCompletedByAdmin(Job $job): void
    {
        $customer = $job->customer;
        if ($customer) {
            NotificationTopicGate::notify(
                $customer,
                UserSetting::NOTIFICATION_JOB_LIFECYCLE,
                new JobCompletedByAdminNotification($job),
            );
        }

        $artisan = $job->artisan;
        if ($artisan) {
            NotificationTopicGate::notify(
                $artisan,
                UserSetting::NOTIFICATION_JOB_LIFECYCLE,
                new JobCompletedByAdminNotification($job),
            );
        }
    }

    /**
     * @param  'customer_ack'|'reschedule'  $context
     */
    public function notifyArtisanWorkInProgress(Job $job, string $context): void
    {
        if (! $job->artisan_id) {
            return;
        }
        $artisan = User::query()->find((int) $job->artisan_id);
        if ($artisan) {
            NotificationTopicGate::notify(
                $artisan,
                UserSetting::NOTIFICATION_JOB_LIFECYCLE,
                new JobInProgressArtisanNotification($job, $context),
            );
        }
    }

    public function notifyArtisanHandshakeProposed(Job $job, string $proposedPriceDisplay): void
    {
        if (! $job->artisan_id) {
            return;
        }
        $artisan = User::query()->find((int) $job->artisan_id);
        if ($artisan) {
            NotificationTopicGate::notify(
                $artisan,
                UserSetting::NOTIFICATION_QUOTES_OFFERS,
                new JobHandshakeProposedNotification($job, $proposedPriceDisplay),
            );
        }
    }

    public function notifyCustomerHandshakeRejected(Job $job): void
    {
        $customer = $job->customer;
        if ($customer) {
            NotificationTopicGate::notify(
                $customer,
                UserSetting::NOTIFICATION_QUOTES_OFFERS,
                new JobHandshakeRejectedNotification($job),
            );
        }
    }

    public function notifyCustomerHandshakeAccepted(Job $job, string $agreedPriceDisplay): void
    {
        $customer = $job->customer;
        if ($customer) {
            NotificationTopicGate::notify(
                $customer,
                UserSetting::NOTIFICATION_QUOTES_OFFERS,
                new JobHandshakeAcceptedNotification($job, $agreedPriceDisplay),
            );
        }
    }

    public function notifyCounterpartyJobCancelled(Job $job, CancellationParty $party): void
    {
        $job->loadMissing(['customer']);

        if ($party === CancellationParty::Customer && $job->artisan_id) {
            $artisanUser = User::query()->find((int) $job->artisan_id);
            if ($artisanUser) {
                NotificationTopicGate::notify(
                    $artisanUser,
                    UserSetting::NOTIFICATION_JOB_LIFECYCLE,
                    new JobCancelledNotification($job, $party),
                );
            }

            return;
        }

        if ($party === CancellationParty::Artisan && $job->customer) {
            NotificationTopicGate::notify(
                $job->customer,
                UserSetting::NOTIFICATION_JOB_LIFECYCLE,
                new JobCancelledNotification($job, $party),
            );

            return;
        }

        if (in_array($party, [CancellationParty::System, CancellationParty::Admin], true)) {
            if ($job->customer) {
                NotificationTopicGate::notify(
                    $job->customer,
                    UserSetting::NOTIFICATION_JOB_LIFECYCLE,
                    new JobCancelledNotification($job, $party),
                );
            }
            if ($job->artisan_id) {
                $artisan = User::query()->find((int) $job->artisan_id);
                if ($artisan) {
                    NotificationTopicGate::notify(
                        $artisan,
                        UserSetting::NOTIFICATION_JOB_LIFECYCLE,
                        new JobCancelledNotification($job, $party),
                    );
                }
            }
        }
    }

    public function notifyArtisanReviewSubmitted(Job $job, JobReview $review): void
    {
        if (! $job->artisan_id) {
            return;
        }
        $artisan = User::query()->find((int) $job->artisan_id);
        if ($artisan) {
            NotificationTopicGate::notify(
                $artisan,
                UserSetting::NOTIFICATION_REVIEWS,
                new JobReviewSubmittedNotification($job, $review),
            );
        }
    }

    public function notifyArtisanReleasedForRedispatch(Job $job, User $previousArtisan): void
    {
        NotificationTopicGate::notify(
            $previousArtisan,
            UserSetting::NOTIFICATION_JOB_LIFECYCLE,
            new JobRedispatchedArtisanNotification($job),
        );
    }
}
