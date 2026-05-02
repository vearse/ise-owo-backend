<?php

namespace App\Contracts\Identity;

use App\DTOs\Artisan\NinVerificationDTO;
use App\Models\ArtisanProfile;
use App\Models\User;

interface IdentityVerificationDriverInterface
{
    public function verifyNin(User $user, ArtisanProfile $profile, string $nin): NinVerificationDTO;
}
