<?php

namespace App\Services\Identity;

use App\Contracts\Identity\AddressVerificationDriverInterface;
use App\DTOs\Identity\AddressVerificationFetchDTO;
use App\DTOs\Identity\AddressVerificationSubmitDTO;
use App\Models\User;
use App\Models\UserLocation;

class NullAddressVerificationDriver implements AddressVerificationDriverInterface
{
    public function submit(User $user, UserLocation $location): AddressVerificationSubmitDTO
    {
        throw new \RuntimeException(
            'Address verification is not configured. Set IDENTITY_ADDRESS_VERIFICATION_DRIVER=dojah and DOJAH_APP_ID / DOJAH_SECRET.'
        );
    }

    public function fetch(string $referenceId): AddressVerificationFetchDTO
    {
        throw new \RuntimeException(
            'Address verification is not configured. Set IDENTITY_ADDRESS_VERIFICATION_DRIVER=dojah and DOJAH_APP_ID / DOJAH_SECRET.'
        );
    }
}
