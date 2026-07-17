<?php

declare(strict_types=1);

namespace App\Events\Auth;

use App\Models\TrustedDevice;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class TrustedDeviceAdded
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public User $user,
        public TrustedDevice $device,
    ) {}
}
