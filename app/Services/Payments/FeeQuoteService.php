<?php

namespace App\Services\Payments;

use App\Support\Money;

class FeeQuoteService
{
    public function quoteFromServiceAmountNgn(float $serviceAmountNgn): array
    {
        $bookingFeePercent = (float) config('payments.customer_booking_fee_percent', 2.5);
        $depositPercent = (float) config('payments.escrow_deposit_percent', 30.0);
        $platformFeePercent = (float) config('payments.artisan_platform_fee_percent', 5.0);

        $serviceKobo = Money::ngnToKobo($serviceAmountNgn);
        $bookingFeeKobo = (int) round($serviceKobo * $bookingFeePercent / 100);
        $depositKobo = (int) round($serviceKobo * $depositPercent / 100);
        $platformFeeKobo = (int) round($serviceKobo * $platformFeePercent / 100);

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
            'fee_config_version' => (string) config('payments.fee_config_version', 'v1'),
            'disclosure' => 'Booking fee is charged when you publish your booking. You can pay the artisan in cash or from your wallet when the job is complete.',
        ];
    }
}
