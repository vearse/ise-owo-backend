<?php

declare(strict_types=1);

namespace App\Events\Auth;

use App\Models\User;
use App\Support\Auth\DeviceContext;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class NewDeviceLoginDetected
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public User $user,
        public DeviceContext $device,
        public bool $trustedAfterLogin,
    ) {}
}
