<?php

namespace App\Services\Identity;

use App\Contracts\Identity\IdentityVerificationDriverInterface;
use App\DTOs\Artisan\NinVerificationDTO;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Support\Identity\NinVerificationUserMessage;

class NullIdentityDriver implements IdentityVerificationDriverInterface
{
    public function verifyNin(User $user, ArtisanProfile $profile, string $nin): NinVerificationDTO
    {
        $kyc = $user->kyc ?? $user->kyc()->create([]);

        $kyc->forceFill([
            'nin' => $nin,
            'nin_status' => 'pending',
            'nin_verified' => false,
            'nin_failure_reason' => 'Identity verification driver is set to null.',
        ])->save();

        return new NinVerificationDTO(
            success: false,
            ninVerificationStatus: 'pending',
            message: NinVerificationUserMessage::pendingUnavailable(),
            rawResponse: null,
        );
    }
}
