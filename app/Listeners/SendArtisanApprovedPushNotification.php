<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ArtisanApproved;
use App\Models\User;
use App\Notifications\ArtisanProfileApprovedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

final class SendArtisanApprovedPushNotification implements ShouldQueue
{
    public function handle(ArtisanApproved $event): void
    {
        $profile = $event->profile->loadMissing('user');
        $user = $profile->user;
        if (! $user instanceof User) {
            return;
        }

        $user->notify(new ArtisanProfileApprovedNotification($profile));
    }
}
