<?php

namespace App\Services\Artisan;

use App\Enums\JobPaymentMethod;
use App\Models\ArtisanEarning;
use App\Models\ArtisanProfile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ArtisanEarningsLedgerService
{
    public function __construct(
        private ArtisanEarningsBreakdownService $breakdown,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function recent(ArtisanProfile $profile, int $limit = 10, ?string $paymentMethod = null): array
    {
        $limit = min(20, max(1, $limit));

        $rows = $this->baseQuery($profile, $paymentMethod)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        return $rows->map(fn (ArtisanEarning $e) => $this->breakdown->formatEarning($e))->all();
    }

    public function history(ArtisanProfile $profile, int $perPage = 15, ?string $paymentMethod = null): LengthAwarePaginator
    {
        $perPage = min(50, max(5, $perPage));

        return $this->baseQuery($profile, $paymentMethod)
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->through(fn (ArtisanEarning $e) => $this->breakdown->formatEarning($e));
    }

    /**
     * @return Builder<ArtisanEarning>
     */
    private function baseQuery(ArtisanProfile $profile, ?string $paymentMethod): Builder
    {
        $query = ArtisanEarning::query()
            ->where('artisan_profile_id', $profile->id)
            ->with([
                'job:id,uuid,title,area,street_address,service_category_id',
                'job.serviceCategory:id,name,icon',
                'job.jobPayment:id,job_id,payment_method',
            ]);

        $this->applyPaymentMethodFilter($query, $paymentMethod);

        return $query;
    }

    /**
     * @param  Builder<ArtisanEarning>  $query
     */
    private function applyPaymentMethodFilter(Builder $query, ?string $paymentMethod): void
    {
        if ($paymentMethod === null) {
            return;
        }

        if ($paymentMethod === JobPaymentMethod::Wallet->value) {
            $query->whereHas(
                'job.jobPayment',
                fn (Builder $q) => $q->where('payment_method', JobPaymentMethod::Wallet->value)
            );

            return;
        }

        if ($paymentMethod === JobPaymentMethod::Cash->value) {
            $query->where(function (Builder $q): void {
                $q->whereDoesntHave('job.jobPayment')
                    ->orWhereHas(
                        'job.jobPayment',
                        fn (Builder $q2) => $q2->where('payment_method', JobPaymentMethod::Cash->value)
                    );
            });
        }
    }
}
