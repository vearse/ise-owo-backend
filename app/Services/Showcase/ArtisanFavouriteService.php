<?php

declare(strict_types=1);

namespace App\Services\Showcase;

use App\Models\ArtisanFavourite;
use App\Models\ArtisanProfile;
use App\Models\User;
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

        return ArtisanFavourite::query()->firstOrCreate([
            'user_id' => $user->id,
            'artisan_profile_id' => $profile->id,
        ]);
    }

    public function unfavourite(User $user, ArtisanProfile $profile): void
    {
        ArtisanFavourite::query()
            ->where('user_id', $user->id)
            ->where('artisan_profile_id', $profile->id)
            ->delete();
    }
}
