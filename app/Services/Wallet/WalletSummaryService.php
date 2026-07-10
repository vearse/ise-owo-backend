<?php

namespace App\Services\Wallet;

use App\Models\User;
use App\Models\Wallet;
use App\Support\Money;

class WalletSummaryService
{
    public function __construct(
        private WalletProvisioner $provisioner,
    ) {}

    public function summaryForUser(User $user): array
    {
        $wallet = $this->provisioner->forUser($user);

        return $this->formatWallet($wallet);
    }

    public function formatWallet(Wallet $wallet): array
    {
        return [
            'available_kobo' => $wallet->available_kobo,
            'available_ngn' => Money::koboToNgn($wallet->available_kobo),
            'payment_protection_kobo' => $wallet->escrow_kobo,
            'payment_protection_ngn' => Money::koboToNgn($wallet->escrow_kobo),
            'currency' => $wallet->currency,
            'status' => $wallet->status,
        ];
    }
}
