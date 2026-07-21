<?php

namespace App\Services\Payments;

use App\Support\Money;

class FeeQuoteService
{
    public function __construct(
        private PlatformFeesPromoService $feesPromo,
    ) {}

    public function quoteFromServiceAmountNgn(float $serviceAmountNgn, bool $isRecurring = false): array
    {
        $promoActive = $this->feesPromo->isActive() && ! $isRecurring;
        $feesFreeUntil = $this->feesPromo->feesFreeUntilDate();

        $bookingFeePercent = $promoActive
            ? 0.0
            : ($isRecurring
                ? (float) config('payments.recurring_booking_fee_percent', 2.5)
                : (float) config('payments.customer_booking_fee_percent', 3));
        $depositPercent = (float) config('payments.escrow_deposit_percent', 30.0);
        $platformFeePercent = $promoActive
            ? 0.0
            : (float) config('payments.artisan_platform_fee_percent', 5.0);

        $serviceKobo = Money::ngnToKobo($serviceAmountNgn);
        $bookingFeeKobo = $promoActive ? 0 : (int) round($serviceKobo * $bookingFeePercent / 100);
        $depositKobo = (int) round($serviceKobo * $depositPercent / 100);
        $platformFeeKobo = $promoActive ? 0 : (int) round($serviceKobo * $platformFeePercent / 100);

        $disclosure = $promoActive
            ? 'Booking and service fees are waived through '.$feesFreeUntil.'. You can pay the artisan in cash or from your wallet when the job is complete.'
            : ($isRecurring
                ? 'Recurring booking fee is charged when you publish. You can pay the artisan in cash or from your wallet when the visit is complete.'
                : 'Booking fee is charged when you publish your booking. You can pay the artisan in cash or from your wallet when the job is complete.');

        return [
            'service_amount_ngn' => Money::koboToNgn($serviceKobo),
            'service_amount_kobo' => $serviceKobo,
            'booking_fee_percent' => $bookingFeePercent,
            'booking_fee_ngn' => Money::koboToNgn($bookingFeeKobo),
            'booking_fee_kobo' => $bookingFeeKobo,
            'deposit_percent' => $depositPercent,
            'deposit_ngn' => Money::koboToNgn($depositKobo),
            'deposit_kobo' => $depositKobo,
            'platform_fee_percent' => $platformFeePercent,
            'platform_fee_kobo' => $platformFeeKobo,
            'fees_promo_active' => $promoActive,
            'fees_free_until' => $feesFreeUntil,
            'is_recurring' => $isRecurring,
            'booking_fee_waived' => $promoActive,
            'fee_config_version' => (string) config('payments.fee_config_version', 'v1'),
            'disclosure' => $disclosure,
        ];
    }
}
