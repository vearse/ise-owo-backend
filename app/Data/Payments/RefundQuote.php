<?php

namespace App\Data\Payments;

use App\Enums\RefundRule;

final readonly class RefundQuote
{
    public function __construct(
        public RefundRule $ruleApplied,
        public string $explanation,
        public int $customerRefundKobo,
        public int $bookingFeeForfeitedKobo,
        public int $artisanCompensationKobo,
        public int $platformCreditKobo,
        public int $strikeDelta,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'rule_applied' => $this->ruleApplied->value,
            'explanation' => $this->explanation,
            'customer_refund_kobo' => $this->customerRefundKobo,
            'booking_fee_forfeited_kobo' => $this->bookingFeeForfeitedKobo,
            'artisan_compensation_kobo' => $this->artisanCompensationKobo,
            'platform_credit_kobo' => $this->platformCreditKobo,
            'strike_delta' => $this->strikeDelta,
        ];
    }
}
