<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\RecurringBillingFrequency;
use App\Models\AppSetting;
use App\Services\Recurring\RecurringBillingScheduleService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RecurringBillingScheduleServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_weekly_period_starts_on_configured_wednesday(): void
    {
        AppSetting::putInt(AppSetting::KEY_RECURRING_BILLING_WEEKLY_DAY, 3);
        Carbon::setTestNow('2026-07-20'); // Monday

        $start = app(RecurringBillingScheduleService::class)->nextPeriodStart(
            RecurringBillingFrequency::Weekly,
        );

        $this->assertSame('2026-07-22', $start->toDateString());
        $this->assertSame(3, $start->isoWeekday());
    }

    public function test_monthly_period_starts_on_configured_day_28(): void
    {
        AppSetting::putInt(AppSetting::KEY_RECURRING_BILLING_MONTHLY_DAY, 28);
        Carbon::setTestNow('2026-07-15');

        $start = app(RecurringBillingScheduleService::class)->nextPeriodStart(
            RecurringBillingFrequency::Monthly,
        );

        $this->assertSame('2026-07-28', $start->toDateString());
    }
}
