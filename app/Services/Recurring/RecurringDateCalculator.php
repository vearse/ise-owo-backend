<?php

namespace App\Services\Recurring;

use App\Enums\RecurringFrequency;
use App\Models\RecurringPlan;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class RecurringDateCalculator
{
    /**
     * @return list<Carbon>
     */
    public function upcomingDates(RecurringPlan $plan, CarbonInterface $from, int $limit = 12): array
    {
        if ($limit < 1) {
            return [];
        }

        $cursor = Carbon::instance($from)->startOfDay();
        $out = [];
        $guard = 0;

        while (count($out) < $limit && $guard < 400) {
            $guard++;
            $next = $this->firstOccurrenceOnOrAfter($plan, $cursor);
            if ($next === null) {
                break;
            }
            $out[] = $next->copy();
            $cursor = $next->copy()->addDay();
        }

        return $out;
    }

    public function firstOccurrenceOnOrAfter(RecurringPlan $plan, CarbonInterface $date): ?Carbon
    {
        $start = Carbon::instance($date)->startOfDay();
        $frequency = $plan->frequency;

        return match ($frequency) {
            RecurringFrequency::Daily => $this->nextDaily($start),
            RecurringFrequency::Weekly => $this->nextWeekly($plan, $start, false),
            RecurringFrequency::Biweekly => $this->nextBiweekly($plan, $start),
            RecurringFrequency::Monthly => $this->nextMonthly($plan, $start),
            default => null,
        };
    }

    public function advanceNextOccurrenceDate(RecurringPlan $plan, CarbonInterface $after): ?Carbon
    {
        return $this->firstOccurrenceOnOrAfter($plan, Carbon::instance($after)->addDay());
    }

    public function countOccurrencesBetween(RecurringPlan $plan, CarbonInterface $start, CarbonInterface $end): int
    {
        $from = Carbon::instance($start)->startOfDay();
        $to = Carbon::instance($end)->startOfDay();
        if ($to->lt($from)) {
            return 0;
        }

        $count = 0;
        $cursor = $from->copy();
        $guard = 0;
        while ($cursor->lte($to) && $guard < 400) {
            $guard++;
            $hit = $this->firstOccurrenceOnOrAfter($plan, $cursor);
            if ($hit === null || $hit->gt($to)) {
                break;
            }
            $count++;
            $cursor = $hit->copy()->addDay();
        }

        return $count;
    }

    private function nextDaily(Carbon $start): Carbon
    {
        return $start->copy();
    }

    private function nextWeekly(RecurringPlan $plan, Carbon $start, bool $biweekly): ?Carbon
    {
        $days = $this->normalizedDaysOfWeek($plan->days_of_week);
        if ($days === []) {
            return null;
        }

        $anchor = Carbon::parse($plan->anchor_date)->startOfDay();

        for ($offset = 0; $offset < 370; $offset++) {
            $candidate = $start->copy()->addDays($offset);
            $isoDow = (int) $candidate->isoWeekday();
            if (! in_array($isoDow, $days, true)) {
                continue;
            }
            if ($biweekly && ! $this->isBiweeklyWeek($anchor, $candidate)) {
                continue;
            }

            return $candidate;
        }

        return null;
    }

    private function nextBiweekly(RecurringPlan $plan, Carbon $start): ?Carbon
    {
        $week1 = $this->normalizedDaysOfWeek($plan->biweekly_week1_days ?? $plan->days_of_week);
        $week2 = $this->normalizedDaysOfWeek($plan->biweekly_week2_days ?? []);
        if ($week1 === [] && $week2 === []) {
            return null;
        }

        $anchor = Carbon::parse($plan->anchor_date)->startOfDay();

        for ($offset = 0; $offset < 370; $offset++) {
            $candidate = $start->copy()->addDays($offset);
            $isoDow = (int) $candidate->isoWeekday();
            $onCycle = $this->isBiweeklyWeek($anchor, $candidate);
            $days = $onCycle ? $week1 : $week2;
            if ($days !== [] && in_array($isoDow, $days, true)) {
                return $candidate;
            }
        }

        return null;
    }

    private function nextMonthly(RecurringPlan $plan, Carbon $start): ?Carbon
    {
        $days = $this->normalizedDaysOfMonth($plan);
        if ($days === []) {
            return null;
        }

        $cursor = $start->copy()->startOfMonth();
        for ($m = 0; $m < 24; $m++) {
            $month = $cursor->copy()->addMonths($m);
            $daysInMonth = $month->daysInMonth;
            $best = null;
            foreach ($days as $dom) {
                $day = min($dom, $daysInMonth);
                $candidate = $month->copy()->day($day)->startOfDay();
                if ($candidate->gte($start) && ($best === null || $candidate->lt($best))) {
                    $best = $candidate;
                }
            }
            if ($best !== null) {
                return $best;
            }
        }

        return null;
    }

    /**
     * @return list<int>
     */
    private function normalizedDaysOfMonth(RecurringPlan $plan): array
    {
        $raw = $plan->days_of_month;
        if (is_array($raw) && $raw !== []) {
            $out = [];
            foreach ($raw as $d) {
                $n = (int) $d;
                if ($n >= 1 && $n <= 28) {
                    $out[] = $n;
                }
            }
            sort($out);

            return array_values(array_unique($out));
        }

        $dom = (int) ($plan->day_of_month ?? 0);
        if ($dom >= 1 && $dom <= 28) {
            return [$dom];
        }

        return [];
    }

    /**
     * @param  array<int>|null  $days
     * @return list<int>
     */
    private function normalizedDaysOfWeek(?array $days): array
    {
        if ($days === null || $days === []) {
            return [];
        }

        $out = [];
        foreach ($days as $d) {
            $n = (int) $d;
            if ($n >= 1 && $n <= 7) {
                $out[] = $n;
            }
        }
        sort($out);

        return array_values(array_unique($out));
    }

    private function isBiweeklyWeek(Carbon $anchor, Carbon $date): bool
    {
        $anchorWeek = $anchor->copy()->startOfWeek(Carbon::MONDAY);
        $dateWeek = $date->copy()->startOfWeek(Carbon::MONDAY);
        $weeksDiff = (int) $anchorWeek->diffInWeeks($dateWeek, false);

        return $weeksDiff % 2 === 0;
    }
}
