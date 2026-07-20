<?php

declare(strict_types=1);

namespace App\Services\Artisan;

use App\Models\User;
use App\Services\Payments\PlatformFeesPromoService;
use App\Services\Payments\PromotionalBenefitService;

class ArtisanFreeTierService
{
    public function __construct(
        private PlatformFeesPromoService $feesPromo,
        private PromotionalBenefitService $promotions,
    ) {}

    /**
     * When true, unsettled cash jobs for normal (non-recurring) work do not count toward the limit.
     * Recurring jobs always count regardless.
     */
    public function cashCountingPausedFor(User $artisan): bool
    {
        if ($this->feesPromo->isActive()) {
            return true;
        }

        if ($this->promotions->hasFreeWithdrawal($artisan)) {
            return true;
        }

        if ($this->promotions->isEarlyArtisan($artisan) && $this->promotions->freeWithdrawalsRemaining($artisan) > 0) {
            return true;
        }

        return false;
    }
}
