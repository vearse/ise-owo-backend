<?php

namespace Tests\Unit;

use App\Enums\RecurringFrequency;
use App\Models\RecurringPlan;
use App\Services\Recurring\RecurringDateCalculator;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RecurringDateCalculatorTest extends TestCase
{
    private RecurringDateCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new RecurringDateCalculator;
    }

    private function plan(array $overrides = []): RecurringPlan
    {
        $plan = new RecurringPlan(array_merge([
            'frequency' => RecurringFrequency::Weekly,
            'anchor_date' => '2026-10-01',
            'days_of_week' => [1, 3, 5],
            'day_of_month' => null,
        ], $overrides));

        return $plan;
    }

    #[Test]
    public function daily_returns_same_day(): void
    {
        $plan = $this->plan(['frequency' => RecurringFrequency::Daily]);
        $d = $this->calculator->firstOccurrenceOnOrAfter($plan, Carbon::parse('2026-11-10'));

        $this->assertSame('2026-11-10', $d?->toDateString());
    }

    #[Test]
    public function weekly_finds_next_matching_weekday(): void
    {
        $plan = $this->plan(['days_of_week' => [1, 5]]);
        // 2026-11-10 is Tuesday
        $d = $this->calculator->firstOccurrenceOnOrAfter($plan, Carbon::parse('2026-11-10'));

        $this->assertSame('2026-11-13', $d?->toDateString()); // Friday
    }

    #[Test]
    public function weekly_returns_multiple_upcoming_dates(): void
    {
        $plan = $this->plan(['days_of_week' => [1, 3]]);
        $dates = $this->calculator->upcomingDates($plan, Carbon::parse('2026-11-09'), 4);

        $this->assertCount(4, $dates);
        $this->assertSame(['2026-11-09', '2026-11-11', '2026-11-16', '2026-11-18'], array_map(
            fn ($d) => $d->toDateString(),
            $dates
        ));
    }

    #[Test]
    public function biweekly_skips_alternate_weeks(): void
    {
        $plan = $this->plan([
            'frequency' => RecurringFrequency::Biweekly,
            'anchor_date' => '2026-10-05', // Monday week A
            'days_of_week' => [1],
        ]);

        $dates = $this->calculator->upcomingDates($plan, Carbon::parse('2026-10-05'), 3);
        $this->assertSame(['2026-10-05', '2026-10-19', '2026-11-02'], array_map(
            fn ($d) => $d->toDateString(),
            $dates
        ));
    }

    #[Test]
    public function biweekly_uses_different_days_per_cycle_week(): void
    {
        $plan = $this->plan([
            'frequency' => RecurringFrequency::Biweekly,
            'anchor_date' => '2026-10-05', // Monday — week 1 of cycle
            'biweekly_week1_days' => [1],
            'biweekly_week2_days' => [3],
            'days_of_week' => [1, 3],
        ]);

        $dates = $this->calculator->upcomingDates($plan, Carbon::parse('2026-10-05'), 4);
        $this->assertSame(['2026-10-05', '2026-10-14', '2026-10-19', '2026-10-28'], array_map(
            fn ($d) => $d->toDateString(),
            $dates
        ));
    }

    #[Test]
    public function monthly_uses_day_of_month_capped_at_28(): void
    {
        $plan = $this->plan([
            'frequency' => RecurringFrequency::Monthly,
            'day_of_month' => 28,
            'days_of_week' => null,
        ]);

        $d = $this->calculator->firstOccurrenceOnOrAfter($plan, Carbon::parse('2026-01-29'));
        $this->assertSame('2026-02-28', $d?->toDateString());
    }

    #[Test]
    public function monthly_never_exceeds_day_28(): void
    {
        $plan = $this->plan([
            'frequency' => RecurringFrequency::Monthly,
            'day_of_month' => 28,
            'days_of_week' => null,
        ]);

        $dates = $this->calculator->upcomingDates($plan, Carbon::parse('2026-01-28'), 3);
        $this->assertSame(['2026-01-28', '2026-02-28', '2026-03-28'], array_map(
            fn ($d) => $d->toDateString(),
            $dates
        ));
    }

    #[Test]
    public function count_occurrences_in_range(): void
    {
        $plan = $this->plan(['days_of_week' => [1, 3, 5]]);
        $count = $this->calculator->countOccurrencesBetween(
            $plan,
            Carbon::parse('2026-11-01'),
            Carbon::parse('2026-11-30')
        );

        $this->assertGreaterThan(10, $count);
    }
}
