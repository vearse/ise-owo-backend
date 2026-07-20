<?php

declare(strict_types=1);

namespace App\Services\Recurring;

use App\Enums\RecurringBillingFrequency;
use App\Models\AppSetting;
use Carbon\Carbon;

final class RecurringBillingScheduleService
{
    /** ISO weekday: 1 = Monday … 7 = Sunday. Default Wednesday = 3. */
    public function weeklyBillingWeekday(): int
    {
        $day = AppSetting::getInt(AppSetting::KEY_RECURRING_BILLING_WEEKLY_DAY, 3);

        return max(1, min(7, $day));
    }

    public function monthlyBillingDayOfMonth(): int
    {
        $day = AppSetting::getInt(AppSetting::KEY_RECURRING_BILLING_MONTHLY_DAY, 28);

        return max(1, min(28, $day));
    }

    public function nextPeriodStart(RecurringBillingFrequency $frequency, ?Carbon $from = null): Carbon
    {
        $from ??= Carbon::today();

        return match ($frequency) {
            RecurringBillingFrequency::Weekly => $this->nextWeeklyBillingDate($from),
            RecurringBillingFrequency::Monthly => $this->nextMonthlyBillingDate($from),
            default => $from->copy()->startOfDay(),
        };
    }

    private function nextWeeklyBillingDate(Carbon $from): Carbon
    {
        $targetIso = $this->weeklyBillingWeekday();
        $candidate = $from->copy()->startOfDay();

        if ($candidate->isoWeekday() === $targetIso) {
            return $candidate;
        }

        while ($candidate->isoWeekday() !== $targetIso) {
            $candidate->addDay();
        }

        return $candidate;
    }

    private function nextMonthlyBillingDate(Carbon $from): Carbon
    {
        $day = $this->monthlyBillingDayOfMonth();
        $candidate = $from->copy()->startOfDay();

        if ((int) $candidate->day === $day) {
            return $candidate;
        }

        if ((int) $candidate->day < $day) {
            $daysInMonth = $candidate->daysInMonth;
            $candidate->day(min($day, $daysInMonth));

            return $candidate;
        }

        $candidate = $candidate->addMonthNoOverflow()->startOfMonth();
        $daysInMonth = $candidate->daysInMonth;
        $candidate->day(min($day, $daysInMonth));

        return $candidate;
    }
}
