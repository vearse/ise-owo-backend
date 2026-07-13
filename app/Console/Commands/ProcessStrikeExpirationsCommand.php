<?php

namespace App\Console\Commands;

use App\Models\ArtisanProfile;
use App\Services\Artisan\StrikeService;
use Illuminate\Console\Command;

class ProcessStrikeExpirationsCommand extends Command
{
    protected $signature = 'strikes:process-expirations';

    protected $description = 'Reinstate artisans whose strike suspension has expired';

    public function handle(StrikeService $strikes): int
    {
        $reinstated = 0;

        ArtisanProfile::query()
            ->where('profile_status', 'suspended')
            ->whereNotNull('suspended_until')
            ->where('suspended_until', '<=', now())
            ->chunkById(100, function ($profiles) use ($strikes, &$reinstated): void {
                foreach ($profiles as $profile) {
                    if ($strikes->reinstateIfExpired($profile)) {
                        ++$reinstated;
                    }
                }
            });

        $this->info("Reinstated {$reinstated} artisan profile(s).");

        return self::SUCCESS;
    }
}
