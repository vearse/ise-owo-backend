<?php

namespace App\Services\Payments;

use App\Models\User;
use App\Models\Wallet;
use App\Notifications\Payments\LowWalletBalanceNotification;
use App\Services\Notifications\PersistInboxThenPushNotifier;

class WalletBalanceNotifier
{
    public function checkAndNotify(User $user, Wallet $wallet): void
    {
        $threshold = (int) config('payments.low_wallet_balance_kobo', 500000);
        if ($wallet->available_kobo > $threshold) {
            return;
        }

        PersistInboxThenPushNotifier::send(
            $user,
            new LowWalletBalanceNotification($wallet->available_kobo),
        );
    }

    public function notifyInsufficientForCharge(User $user, Wallet $wallet, int $requiredKobo): void
    {
        if ($wallet->available_kobo >= $requiredKobo) {
            return;
        }

        PersistInboxThenPushNotifier::send(
            $user,
            new LowWalletBalanceNotification($wallet->available_kobo, $requiredKobo),
        );
    }
}
