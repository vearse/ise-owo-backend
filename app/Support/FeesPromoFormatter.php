<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\UserType;
use App\Models\User;
use App\Services\Payments\PlatformFeesPromoService;
use App\Services\Payments\PromotionalBenefitService;

final class FeesPromoFormatter
{
    public function __construct(
        private PlatformFeesPromoService $feesPromo,
        private PromotionalBenefitService $promotions,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function forUser(User $user): array
    {
        $launchActive = $this->feesPromo->isActive();
        $feesFreeUntil = $this->feesPromo->feesFreeUntilDate();
        $bookingFeePercent = (float) config('payments.customer_booking_fee_percent', 2.75);
        $platformFeePercent = (float) config('payments.artisan_platform_fee_percent', 5.75);

        $payload = [
            'launch_promo' => [
                'active' => $launchActive,
                'free_until' => $feesFreeUntil,
                'label' => 'Launch promo',
            ],
            'booking_fee_percent' => $bookingFeePercent,
            'platform_fee_percent' => $platformFeePercent,
        ];

        if ($user->user_type === UserType::User) {
            $payload['welcome_credits'] = [
                'label' => 'Welcome credits',
                'free_booking_fees_allowance' => $this->promotions->freeBookingFeeAllowance($user),
                'free_booking_fees_remaining' => $this->promotions->freeBookingFeesRemaining($user),
            ];
            $payload['early_adopter'] = [
                'label' => 'Early adopter',
                'active' => $this->promotions->isEarlyCustomer($user),
                'threshold' => (int) config('payments.early_customer_promo_limit', 100),
                'extra_allowance' => (int) config('payments.early_promo_extra_allowance', 1),
            ];
        } else {
            $payload['welcome_credits'] = [
                'label' => 'Welcome credits',
                'free_withdrawals_allowance' => $this->promotions->freeWithdrawalAllowance($user),
                'free_withdrawals_remaining' => $this->promotions->freeWithdrawalsRemaining($user),
            ];
            $payload['early_adopter'] = [
                'label' => 'Early adopter',
                'active' => $this->promotions->isEarlyArtisan($user),
                'threshold' => (int) config('payments.early_artisan_promo_limit', 100),
                'extra_allowance' => (int) config('payments.early_promo_extra_allowance', 1),
            ];
        }

        return $payload;
    }
}
