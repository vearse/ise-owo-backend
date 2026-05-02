<?php

namespace App\Contracts\Identity;

use App\DTOs\Identity\AddressVerificationFetchDTO;
use App\DTOs\Identity\AddressVerificationSubmitDTO;
use App\Models\User;
use App\Models\UserLocation;

interface AddressVerificationDriverInterface
{
    public function submit(User $user, UserLocation $location): AddressVerificationSubmitDTO;

    public function fetch(string $referenceId): AddressVerificationFetchDTO;
}
