<?php

namespace App\Services\Payments;

use App\Enums\WalletTransactionType;
use App\Models\FraudFlag;
use App\Models\User;
use App\Models\WalletTransaction;
use Carbon\Carbon;

class FraudDetectionService
{
    public function shouldReviewPayout(User $user, int $amountKobo): bool
    {
        $threshold = (int) config('payments.fraud_velocity_threshold_kobo', 50000000);
        $since = Carbon::now()->subDay();

        $topUpSum = (int) WalletTransaction::query()
            ->whereHas('wallet', fn ($q) => $q->where('user_id', $user->id))
            ->where('type', WalletTransactionType::TopUp)
            ->where('created_at', '>=', $since)
            ->sum('amount_kobo');

        $payoutSum = (int) WalletTransaction::query()
            ->whereHas('wallet', fn ($q) => $q->where('user_id', $user->id))
            ->where('type', WalletTransactionType::Payout)
            ->where('created_at', '>=', $since)
            ->sum('amount_kobo');

        $velocity = $topUpSum + $payoutSum + $amountKobo;
        if ($velocity >= $threshold) {
            $this->flag($user, 'velocity_threshold', $velocity, [
                'top_up_kobo' => $topUpSum,
                'payout_kobo' => $payoutSum,
                'requested_kobo' => $amountKobo,
            ]);

            return true;
        }

        return false;
    }

    public function flag(User $user, string $reason, int $amountKobo, array $metadata = []): FraudFlag
    {
        return FraudFlag::query()->create([
            'user_id' => $user->id,
            'reason' => $reason,
            'amount_kobo' => $amountKobo,
            'status' => 'open',
            'metadata' => $metadata ?: null,
        ]);
    }
}
