<?php

declare(strict_types=1);

namespace App\Services\Showcase;

use App\Models\ArtisanFavourite;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Models\UserSetting;
use App\Notifications\Showcase\ShowcaseFavouritedNotification;
use App\Services\Notifications\NotificationTopicGate;
use Illuminate\Validation\ValidationException;

final class ArtisanFavouriteService
{
    public function isFavourited(User $user, ArtisanProfile $profile): bool
    {
        return ArtisanFavourite::query()
            ->where('user_id', $user->id)
            ->where('artisan_profile_id', $profile->id)
            ->exists();
    }

    public function favourite(User $user, ArtisanProfile $profile): ArtisanFavourite
    {
        if ((int) $profile->user_id === (int) $user->id) {
            throw ValidationException::withMessages(['artisan' => ['You cannot favourite yourself.']]);
        }

        $row = ArtisanFavourite::query()->firstOrCreate([
            'user_id' => $user->id,
            'artisan_profile_id' => $profile->id,
        ]);

        if ($row->wasRecentlyCreated) {
            $profile->loadMissing('user');
            if ($profile->user !== null) {
                NotificationTopicGate::notify(
                    $profile->user,
                    UserSetting::NOTIFICATION_SHOWCASE,
                    new ShowcaseFavouritedNotification($profile, $user),
                );
            }
        }

        return $row;
    }

    public function unfavourite(User $user, ArtisanProfile $profile): void
    {
        ArtisanFavourite::query()
            ->where('user_id', $user->id)
            ->where('artisan_profile_id', $profile->id)
            ->delete();
    }
}
