<?php

namespace App\Services\Wallet;

use App\Models\User;
use App\Models\Wallet;
use App\Services\Artisan\ArtisanCashLimitService;
use App\Services\Payments\PromotionalBenefitService;
use App\Support\FeesPromoFormatter;
use App\Support\Money;

class WalletSummaryService
{
    public function __construct(
        private WalletProvisioner $provisioner,
        private PromotionalBenefitService $promotions,
        private ArtisanCashLimitService $cashLimit,
        private ArtisanServiceFeeReserveService $serviceFeeReserve,
    ) {}

    public function summaryForUser(User $user): array
    {
        $wallet = $this->provisioner->forUser($user);
        if ($user->artisanProfile) {
            $this->serviceFeeReserve->syncForUser($user);
            $wallet = $wallet->fresh() ?? $wallet;
        }

        return $this->formatWallet($wallet, $user);
    }

    public function formatWallet(Wallet $wallet, ?User $user = null): array
    {
        $summary = [
            'available_kobo' => $wallet->available_kobo,
            'available_ngn' => Money::koboToNgn($wallet->available_kobo),
            'payment_protection_kobo' => $wallet->escrow_kobo,
            'payment_protection_ngn' => Money::koboToNgn($wallet->escrow_kobo),
            'currency' => $wallet->currency,
            'status' => $wallet->status,
        ];

        if ($user) {
            $summary['free_booking_fees_remaining'] = $this->promotions->freeBookingFeesRemaining($user);
            $summary['free_withdrawals_allowance'] = $this->promotions->freeWithdrawalAllowance($user);
            $summary['free_withdrawals_used'] = (int) $user->free_withdrawals_used;
            $summary['free_withdrawals_remaining'] = $this->promotions->freeWithdrawalsRemaining($user);
            $summary['next_withdrawal_fee_type'] = $summary['free_withdrawals_remaining'] > 0 ? 'free' : 'standard';
        }

        if ($user) {
            $summary['fees_promo'] = app(FeesPromoFormatter::class)->forUser($user);
            if ($user->artisanProfile) {
                $summary['cash_limit'] = $this->cashLimit->summaryForProfile($user->artisanProfile);
                if (($wallet->service_fee_reserved_kobo ?? 0) > 0) {
                    $summary['service_fee_reserved_kobo'] = (int) $wallet->service_fee_reserved_kobo;
                    $summary['service_fee_reserved_ngn'] = Money::koboToNgn((int) $wallet->service_fee_reserved_kobo);
                }
            }
        }

        $summary['payout_standard_fee_percent'] = (float) config('payments.payout_standard_fee_percent', 5.5);
        $summary['payout_instant_fee_percent'] = (float) config('payments.payout_instant_fee_percent', 5.75);
        $summary['customer_booking_fee_percent'] = (float) config('payments.customer_booking_fee_percent', 3);
        $summary['recurring_booking_fee_percent'] = (float) config('payments.recurring_booking_fee_percent', 2.5);
        $summary['top_up_fee_percent'] = (float) config('payments.top_up_fee_percent', 1.5);

        return $summary;
    }
}
