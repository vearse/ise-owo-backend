<?php

namespace App\Services\Artisan;

use App\Models\ArtisanEarning;
use App\Models\ArtisanProfile;
use App\Models\PayoutRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as PaginatorInstance;
use Illuminate\Support\Collection;

class ArtisanWalletActivityService
{
    public function __construct(
        private ArtisanEarningsBreakdownService $breakdown,
    ) {}

    public function paginate(ArtisanProfile $profile, int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        $perPage = min(50, max(5, $perPage));
        $page = max(1, $page);

        $earnings = ArtisanEarning::query()
            ->where('artisan_profile_id', $profile->id)
            ->with(['job:id,uuid,title'])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (ArtisanEarning $e) => $this->formatEarningRow($e));

        $payouts = PayoutRequest::query()
            ->where('artisan_profile_id', $profile->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (PayoutRequest $p) => $this->formatPayoutRow($p));

        /** @var Collection<int, array<string, mixed>> $merged */
        $merged = $earnings->concat($payouts)
            ->sortByDesc(fn (array $row) => $row['sort_at'])
            ->values();

        $total = $merged->count();
        $slice = $merged->slice(($page - 1) * $perPage, $perPage)->values()->all();

        return new PaginatorInstance(
            $slice,
            $total,
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()],
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function recent(ArtisanProfile $profile, int $limit = 10): array
    {
        $limit = min(20, max(1, $limit));
        $paginator = $this->paginate($profile, $limit, 1);

        return $paginator->items();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatEarningRow(ArtisanEarning $earning): array
    {
        $formatted = $this->breakdown->formatEarning($earning);
        $job = $earning->job;

        return [
            'id' => 'earning:'.$earning->id,
            'type' => 'earning',
            'amount_kobo' => $formatted['net_kobo'],
            'status' => $earning->status,
            'title' => $job?->title ?? 'Job earning',
            'subtitle' => $this->earningSubtitle($earning->status),
            'created_at' => $earning->created_at?->toIso8601String(),
            'sort_at' => $earning->created_at?->timestamp ?? 0,
            'job_uuid' => $job?->uuid,
            'payout_uuid' => null,
            'earning_id' => $earning->id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPayoutRow(PayoutRequest $payout): array
    {
        $bankName = is_array($payout->bank_snapshot)
            ? ($payout->bank_snapshot['bank_name'] ?? 'Bank account')
            : 'Bank account';

        return [
            'id' => 'payout:'.$payout->uuid,
            'type' => 'withdrawal',
            'amount_kobo' => (int) $payout->amount_kobo,
            'status' => $payout->status?->value ?? (string) $payout->status,
            'title' => 'Withdrawal',
            'subtitle' => $bankName,
            'created_at' => $payout->created_at?->toIso8601String(),
            'sort_at' => $payout->created_at?->timestamp ?? 0,
            'job_uuid' => null,
            'payout_uuid' => $payout->uuid,
            'earning_id' => null,
        ];
    }

    private function earningSubtitle(string $status): string
    {
        return match ($status) {
            'pending' => 'Pending — available after maturation',
            'available' => 'Credited to wallet',
            'paid_out' => 'Paid out',
            default => 'Earning',
        };
    }
}
