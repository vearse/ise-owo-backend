<?php

namespace App\Services\Payments;

use App\Enums\UserType;
use App\Models\User;

class PromotionalBenefitService
{
    public function freeBookingFeeAllowance(User $user): int
    {
        $base = (int) config('payments.customer_free_booking_fees', 2);

        if ($this->isEarlyCustomer($user)) {
            $base += (int) config('payments.early_promo_extra_allowance', 1);
        }

        return max(0, $base);
    }

    public function freeBookingFeesRemaining(User $user): int
    {
        return max(0, $this->freeBookingFeeAllowance($user) - (int) $user->free_booking_fees_used);
    }

    public function hasFreeBookingFee(User $user): bool
    {
        return $this->freeBookingFeesRemaining($user) > 0;
    }

    public function consumeFreeBookingFee(User $user): void
    {
        $user->increment('free_booking_fees_used');
    }

    public function freeWithdrawalAllowance(User $user): int
    {
        $base = (int) config('payments.artisan_free_withdrawals', 2);

        if ($this->isEarlyArtisan($user)) {
            $base += (int) config('payments.early_promo_extra_allowance', 1);
        }

        return max(0, $base);
    }

    public function freeWithdrawalsRemaining(User $user): int
    {
        return max(0, $this->freeWithdrawalAllowance($user) - (int) $user->free_withdrawals_used);
    }

    public function hasFreeWithdrawal(User $user): bool
    {
        return $this->freeWithdrawalsRemaining($user) > 0;
    }

    public function consumeFreeWithdrawal(User $user): void
    {
        $user->increment('free_withdrawals_used');
    }

    private function isEarlyCustomer(User $user): bool
    {
        if ($user->user_type !== UserType::User) {
            return false;
        }

        $limit = (int) config('payments.early_customer_promo_limit', 100);
        if ($limit <= 0) {
            return false;
        }

        $thresholdId = User::query()
            ->where('user_type', UserType::User)
            ->orderBy('id')
            ->skip($limit - 1)
            ->value('id');

        return $thresholdId !== null && (int) $user->id <= (int) $thresholdId;
    }

    private function isEarlyArtisan(User $user): bool
    {
        if ($user->user_type !== UserType::Artisan) {
            return false;
        }

        $limit = (int) config('payments.early_artisan_promo_limit', 100);
        if ($limit <= 0) {
            return false;
        }

        $thresholdId = User::query()
            ->where('user_type', UserType::Artisan)
            ->orderBy('id')
            ->skip($limit - 1)
            ->value('id');

        return $thresholdId !== null && (int) $user->id <= (int) $thresholdId;
    }
}
