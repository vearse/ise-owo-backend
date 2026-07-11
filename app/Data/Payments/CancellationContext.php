<?php

namespace App\Data\Payments;

use App\Enums\CancellationParty;
use App\Enums\RefundRule;

final readonly class CancellationContext
{
    public function __construct(
        public CancellationParty $party,
        public bool $hasEscrowHold,
        public int $heldKobo,
        public int $serviceAmountKobo,
        public int $bookingFeeKobo,
        public ?\Carbon\CarbonInterface $scheduledAt,
        public ?\Carbon\CarbonInterface $cancelledAt,
        public bool $artisanArrived,
        public bool $hasOpenDispute,
        public bool $artisanAccepted,
    ) {}
}
