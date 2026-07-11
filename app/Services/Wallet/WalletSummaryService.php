<?php

namespace App\Services\Wallet;

use App\Models\User;
use App\Models\Wallet;
use App\Services\Payments\PromotionalBenefitService;
use App\Support\Money;

class WalletSummaryService
{
    public function __construct(
        private WalletProvisioner $provisioner,
        private PromotionalBenefitService $promotions,
    ) {}

    public function summaryForUser(User $user): array
    {
        $wallet = $this->provisioner->forUser($user);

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
            $summary['free_withdrawals_remaining'] = $this->promotions->freeWithdrawalsRemaining($user);
        }

        return $summary;
    }
}
