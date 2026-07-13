<?php

namespace App\Services\Wallet;

use App\Models\User;
use App\Models\Wallet;

class WalletProvisioner
{
    public function forUser(User $user): Wallet
    {
        $existing = Wallet::query()->where('user_id', $user->id)->first();
        if ($existing) {
            return $existing;
        }

        return Wallet::query()->create([
            'user_id' => $user->id,
            'available_kobo' => 0,
            'escrow_kobo' => 0,
            'currency' => 'NGN',
            'status' => 'active',
        ]);
    }
}
