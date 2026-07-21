<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\AppSetting;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class PlatformFeesPromoService
{
    public const DEFAULT_FEES_FREE_UNTIL = '2026-07-17';

    public function feesFreeUntilDate(): string
    {
        $raw = AppSetting::getString(AppSetting::KEY_FEES_FREE_UNTIL, self::DEFAULT_FEES_FREE_UNTIL);

        return $this->normalizeDate($raw) ?? self::DEFAULT_FEES_FREE_UNTIL;
    }

    public function isActive(?CarbonInterface $at = null): bool
    {
        $until = $this->feesFreeUntilDate();
        if ($until === '') {
            return false;
        }

        $moment = ($at ?? now())->copy()->startOfDay();
        $end = Carbon::parse($until.' 00:00:00', config('app.timezone', 'UTC'))->startOfDay();

        return $moment->lte($end);
    }

    private function normalizeDate(string $raw): ?string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        try {
            return Carbon::parse($trimmed)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
