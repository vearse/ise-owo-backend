<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\TrustedDevice;
use Illuminate\Console\Command;

final class ExpireInactiveTrustedDevices extends Command
{
    protected $signature = 'trusted-devices:expire-inactive';

    protected $description = 'Revoke trusted devices inactive beyond the configured expiry window';

    public function handle(): int
    {
        $expiryDays = (int) config('trusted_devices.inactivity_expiry_days', 0);
        if ($expiryDays <= 0) {
            $this->info('Inactivity expiry is disabled (trusted_devices.inactivity_expiry_days = 0).');

            return self::SUCCESS;
        }

        $cutoff = now()->subDays($expiryDays);

        $count = TrustedDevice::query()
            ->where('is_active', true)
            ->where('last_used_at', '<', $cutoff)
            ->update([
                'is_active' => false,
                'revoked_at' => now(),
                'revoke_reason' => 'inactivity',
            ]);

        $this->info("Revoked {$count} inactive trusted device(s).");

        return self::SUCCESS;
    }
}
