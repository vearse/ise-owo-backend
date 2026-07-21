<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\JobEscrowStatus;
use App\Enums\JobStatus;
use App\Enums\RefundRecordStatus;
use App\Enums\WalletTransactionType;
use App\Models\Job;
use App\Models\JobPayment;
use App\Models\RefundRecord;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Platform revenue and wallet movement totals for the admin dashboard and payments desk.
 */
final class AdminFinanceSummaryService
{
    /**
     * @return array{
     *     admin_wallet_kobo: int,
     *     booking_fees_kobo: int,
     *     platform_fees_kobo: int,
     *     refunds_issued_kobo: int,
     *     top_ups_kobo: int,
     *     payouts_kobo: int,
     *     escrow_held_kobo: int,
     *     completed_job_value_kobo: int,
     * }
     */
    public function summary(?Carbon $from = null, ?Carbon $to = null): array
    {
        $bookingFromReleased = (int) JobPayment::query()
            ->where('escrow_status', JobEscrowStatus::Released)
            ->when($from !== null, fn (Builder $q) => $q->where('released_at', '>=', $from))
            ->when($to !== null, fn (Builder $q) => $q->where('released_at', '<=', $to))
            ->sum('booking_fee_kobo');

        $bookingForfeited = $this->sumRefundAmountField('booking_fee_forfeited_kobo', $from, $to);

        $bookingFeesKobo = $bookingFromReleased + $bookingForfeited;

        $platformFeesKobo = (int) JobPayment::query()
            ->where('escrow_status', JobEscrowStatus::Released)
            ->when($from !== null, fn (Builder $q) => $q->where('released_at', '>=', $from))
            ->when($to !== null, fn (Builder $q) => $q->where('released_at', '<=', $to))
            ->sum('platform_fee_kobo');

        $cancellationFeesKobo = $this->sumWalletTransactions(
            WalletTransactionType::CancellationFee,
            $from,
            $to,
        );

        $refundsIssuedKobo = $this->sumRefundAmountField('customer_refund_kobo', $from, $to);

        $topUpsKobo = $this->sumWalletTransactions(WalletTransactionType::TopUp, $from, $to);

        $payoutsKobo = $this->sumWalletTransactions(WalletTransactionType::Payout, $from, $to);

        $completedJobValueKobo = (int) round(
            (float) Job::query()
                ->operational()
                ->whereNull('recurring_plan_id')
                ->where('status', JobStatus::Completed->value)
                ->whereNotNull('completed_at')
                ->when($from !== null, fn (Builder $q) => $q->where('completed_at', '>=', $from))
                ->when($to !== null, fn (Builder $q) => $q->where('completed_at', '<=', $to))
                ->sum('agreed_price') * 100
        );

        return [
            'admin_wallet_kobo' => $bookingFeesKobo + $platformFeesKobo + $cancellationFeesKobo,
            'booking_fees_kobo' => $bookingFeesKobo,
            'platform_fees_kobo' => $platformFeesKobo,
            'refunds_issued_kobo' => $refundsIssuedKobo,
            'top_ups_kobo' => $topUpsKobo,
            'payouts_kobo' => $payoutsKobo,
            'escrow_held_kobo' => (int) Wallet::query()->sum('escrow_kobo'),
            'completed_job_value_kobo' => $completedJobValueKobo,
        ];
    }

    /**
     * @return array{from: ?Carbon, to: ?Carbon}
     */
    public function dateRangeFromFilters(array $filters): array
    {
        $from = ! empty($filters['date_from'])
            ? Carbon::parse($filters['date_from'])->startOfDay()
            : null;
        $to = ! empty($filters['date_to'])
            ? Carbon::parse($filters['date_to'])->endOfDay()
            : null;

        return ['from' => $from, 'to' => $to];
    }

    private function sumRefundAmountField(string $field, ?Carbon $from, ?Carbon $to): int
    {
        return (int) RefundRecord::query()
            ->where('status', RefundRecordStatus::Completed)
            ->when($from !== null, fn (Builder $q) => $q->where('completed_at', '>=', $from))
            ->when($to !== null, fn (Builder $q) => $q->where('completed_at', '<=', $to))
            ->get()
            ->sum(static fn (RefundRecord $record): int => (int) ($record->amounts[$field] ?? 0));
    }

    private function sumWalletTransactions(WalletTransactionType $type, ?Carbon $from, ?Carbon $to): int
    {
        return (int) WalletTransaction::query()
            ->where('type', $type)
            ->when($from !== null, fn (Builder $q) => $q->where('created_at', '>=', $from))
            ->when($to !== null, fn (Builder $q) => $q->where('created_at', '<=', $to))
            ->sum('amount_kobo');
    }
}
