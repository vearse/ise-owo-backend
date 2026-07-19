<?php

namespace App\Services\Artisan;

use App\Enums\JobEscrowStatus;
use App\Enums\JobPaymentMethod;
use App\Enums\JobStatus;
use App\Models\ArtisanProfile;
use App\Models\Job;
use App\Models\JobPayment;
use App\Services\Payments\PlatformFeesPromoService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use App\Exceptions\CashLimitBlockedException;

class ArtisanCashLimitService
{
    public function __construct(
        private PlatformFeesPromoService $feesPromo,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function status(ArtisanProfile $profile, bool $includeJobs = true): array
    {
        $max = $this->maxUnsettledJobs();
        $count = $this->unsettledCount($profile);
        $remaining = max(0, $max - $count);
        $mode = $this->effectiveMode();
        $blocked = $this->isAcceptanceBlocked($profile);
        $warnThreshold = (int) config('artisan_cash_limit.warn_threshold', 2);
        $serviceFeeOwed = $this->serviceFeeOwedKobo($profile);
        $quote = $this->quoteSettlementForProfile($profile, $serviceFeeOwed);
        $discountExpiresAt = $this->settlementDiscountExpiresAt($profile);

        $payload = [
            'max_unsettled_jobs' => $max,
            'unsettled_count' => $count,
            'remaining_slots' => $remaining,
            'show_countdown' => $count >= 1,
            'countdown_label' => $this->buildCountdownLabel($count, $max, $remaining, $serviceFeeOwed, $blocked, $quote),
            'is_blocked' => $blocked,
            'is_warning' => $count >= $warnThreshold && ! $blocked,
            'mode' => $mode,
            'service_fee_owed_kobo' => $serviceFeeOwed,
            'settlement_discount_eligible' => $quote['discount_eligible'],
            'settlement_discount_expires_at' => $discountExpiresAt?->toIso8601String(),
            'settlement_discount_percent' => $quote['discount_percent'],
            'settlement_discount_kobo' => $quote['discount_kobo'],
            'settlement_payable_kobo' => $quote['payable_kobo'],
        ];

        if ($includeJobs) {
            $payload['jobs'] = $this->formatUnsettledJobs($profile);
        }

        return $payload;
    }

    /**
     * Lightweight embed for auth/me and wallet payloads.
     *
     * @return array<string, mixed>|null
     */
    public function summaryForProfile(?ArtisanProfile $profile): ?array
    {
        if (! $profile) {
            return null;
        }

        $status = $this->status($profile, includeJobs: false);

        return [
            'show_countdown' => $status['show_countdown'],
            'unsettled_count' => $status['unsettled_count'],
            'max_unsettled_jobs' => $status['max_unsettled_jobs'],
            'remaining_slots' => $status['remaining_slots'],
            'countdown_label' => $status['countdown_label'],
            'is_blocked' => $status['is_blocked'],
            'service_fee_owed_kobo' => $status['service_fee_owed_kobo'],
            'settlement_discount_eligible' => $status['settlement_discount_eligible'],
            'settlement_discount_expires_at' => $status['settlement_discount_expires_at'],
            'settlement_discount_percent' => $status['settlement_discount_percent'],
            'settlement_payable_kobo' => $status['settlement_payable_kobo'],
        ];
    }

    public function isAcceptanceBlocked(ArtisanProfile $profile): bool
    {
        if ($this->feesPromo->isActive()) {
            return false;
        }

        if ($this->effectiveMode() !== 'enforce') {
            return false;
        }

        return $this->unsettledCount($profile) >= $this->maxUnsettledJobs();
    }

    /**
     * @throws CashLimitBlockedException
     */
    public function assertCanAccept(ArtisanProfile $profile): void
    {
        if (! $this->isAcceptanceBlocked($profile)) {
            return;
        }

        throw new CashLimitBlockedException($this->status($profile, includeJobs: false));
    }

    public function unsettledCashJobsQuery(ArtisanProfile $profile): Builder
    {
        if ($this->feesPromo->isActive()) {
            return Job::query()->whereRaw('1 = 0');
        }

        return Job::query()
            ->where('artisan_id', $profile->user_id)
            ->where('status', JobStatus::Completed)
            ->whereHas('jobPayment', function (Builder $q): void {
                $q->where('payment_method', JobPaymentMethod::Cash)
                    ->where('platform_fee_kobo', '>', 0)
                    ->whereNull('cash_service_fee_settled_at')
                    ->whereIn('escrow_status', [
                        JobEscrowStatus::Captured->value,
                        JobEscrowStatus::Released->value,
                    ]);
            })
            ->with(['jobPayment', 'recurringPlan']);
    }

    public function unsettledCount(ArtisanProfile $profile): int
    {
        return $this->unsettledCashJobsQuery($profile)->count();
    }

    public function serviceFeeOwedKobo(ArtisanProfile $profile): int
    {
        if ($this->feesPromo->isActive()) {
            return 0;
        }

        return (int) JobPayment::query()
            ->whereHas('job', function (Builder $q) use ($profile): void {
                $q->where('artisan_id', $profile->user_id)
                    ->where('status', JobStatus::Completed);
            })
            ->where('payment_method', JobPaymentMethod::Cash)
            ->where('platform_fee_kobo', '>', 0)
            ->whereNull('cash_service_fee_settled_at')
            ->whereIn('escrow_status', [
                JobEscrowStatus::Captured->value,
                JobEscrowStatus::Released->value,
            ])
            ->sum('platform_fee_kobo');
    }

    /**
     * When the artisan reached the max unsettled cash-job count (completion time of the Nth job).
     */
    public function thresholdReachedAt(ArtisanProfile $profile): ?Carbon
    {
        $max = $this->maxUnsettledJobs();
        $jobs = $this->unsettledCashJobsQuery($profile)
            ->orderBy('completed_at')
            ->limit($max)
            ->get(['id', 'completed_at']);

        if ($jobs->count() < $max) {
            return null;
        }

        $completedAt = $jobs->last()?->completed_at;

        return $completedAt instanceof Carbon ? $completedAt : null;
    }

    public function settlementDiscountHours(): int
    {
        return (int) config('artisan_cash_limit.settlement_discount_hours', 72);
    }

    public function settlementDiscountExpiresAt(ArtisanProfile $profile): ?Carbon
    {
        $thresholdAt = $this->thresholdReachedAt($profile);
        if (! $thresholdAt) {
            return null;
        }

        return $thresholdAt->copy()->addHours($this->settlementDiscountHours());
    }

    public function isSettlementDiscountEligible(ArtisanProfile $profile): bool
    {
        $expiresAt = $this->settlementDiscountExpiresAt($profile);

        return $expiresAt !== null && now()->lte($expiresAt);
    }

    /**
     * @return array{
     *     gross_service_fee_kobo: int,
     *     discount_eligible: bool,
     *     discount_percent: float,
     *     discount_kobo: int,
     *     payable_kobo: int
     * }
     */
    public function quoteSettlementForProfile(ArtisanProfile $profile, ?int $grossServiceFeeKobo = null): array
    {
        $gross = $grossServiceFeeKobo ?? $this->serviceFeeOwedKobo($profile);
        $eligible = $this->isSettlementDiscountEligible($profile);

        if (! $eligible || $gross <= 0) {
            return [
                'gross_service_fee_kobo' => $gross,
                'discount_eligible' => false,
                'discount_percent' => 0.0,
                'discount_kobo' => 0,
                'payable_kobo' => $gross,
            ];
        }

        $discountPercent = (float) config('artisan_cash_limit.settlement_discount_percent', 5);
        $discountKobo = (int) round($gross * $discountPercent / 100);

        return [
            'gross_service_fee_kobo' => $gross,
            'discount_eligible' => true,
            'discount_percent' => $discountPercent,
            'discount_kobo' => $discountKobo,
            'payable_kobo' => max(0, $gross - $discountKobo),
        ];
    }

    /**
     * @return array{gross_service_fee_kobo: int, discount_percent: float, discount_kobo: int, payable_kobo: int}
     *
     * @deprecated Use quoteSettlementForProfile() so discount eligibility respects the 72h window.
     */
    public function quoteSettlement(int $grossServiceFeeKobo): array
    {
        $discountPercent = (float) config('artisan_cash_limit.settlement_discount_percent', 5);
        $discountKobo = (int) round($grossServiceFeeKobo * $discountPercent / 100);
        $payableKobo = max(0, $grossServiceFeeKobo - $discountKobo);

        return [
            'gross_service_fee_kobo' => $grossServiceFeeKobo,
            'discount_percent' => $discountPercent,
            'discount_kobo' => $discountKobo,
            'payable_kobo' => $payableKobo,
        ];
    }

    /**
     * @return Collection<int, Job>
     */
    public function unsettledJobs(ArtisanProfile $profile): Collection
    {
        return $this->unsettledCashJobsQuery($profile)
            ->orderByDesc('completed_at')
            ->get();
    }

    public function maxUnsettledJobs(): int
    {
        return (int) config('artisan_cash_limit.max_unsettled_cash_jobs', 3);
    }

    public function effectiveMode(): string
    {
        $mode = (string) config('artisan_cash_limit.mode', 'warn_only');
        if ($mode !== 'enforce') {
            return $mode;
        }

        $enforceAfter = config('artisan_cash_limit.enforce_after');
        if ($enforceAfter && Carbon::parse($enforceAfter)->isFuture()) {
            return 'warn_only';
        }

        return 'enforce';
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function formatUnsettledJobs(ArtisanProfile $profile): array
    {
        return $this->unsettledJobs($profile)->map(function (Job $job): array {
            $payment = $job->jobPayment;

            return [
                'job_uuid' => $job->uuid,
                'title' => $job->title,
                'completed_at' => $job->completed_at?->toIso8601String(),
                'service_fee_kobo' => (int) ($payment?->platform_fee_kobo ?? 0),
                'gross_amount_kobo' => (int) ($payment?->service_amount_kobo ?? 0),
                'is_recurring_visit' => $job->recurring_plan_id !== null,
                'recurring_plan_uuid' => $job->recurringPlan?->uuid,
            ];
        })->values()->all();
    }

    private function buildCountdownLabel(
        int $count,
        int $max,
        int $remaining,
        int $serviceFeeOwedKobo,
        bool $blocked,
        array $quote,
    ): string {
        if ($count <= 0) {
            return '';
        }

        $feePart = $serviceFeeOwedKobo > 0
            ? ' · ₦'.Money::formatNgn($serviceFeeOwedKobo).' service fee owed'
            : '';

        if ($blocked) {
            $discountPart = $quote['discount_eligible']
                ? ' · 5% off for a limited time'
                : '';

            return "{$count}/{$max} cash jobs · Pay service fees to accept new jobs{$feePart}{$discountPart}";
        }

        $slotWord = $remaining === 1 ? '1 left' : "{$remaining} left";

        return "{$count}/{$max} cash jobs{$feePart} · {$slotWord} before pause";
    }
}
