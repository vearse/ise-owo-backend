<?php

namespace App\Services\Payments\Gateway;

interface PaymentGatewayDriver
{
    /**
     * @return array{reference: string, authorization_url: string, access_code?: string}
     */
    public function initializeTopUp(
        string $email,
        int $amountKobo,
        string $reference,
        array $metadata = [],
        ?string $callbackUrl = null,
    ): array;

    /**
     * @return array{status: string, amount_kobo: int, reference: string, paid_at?: string}
     */
    public function verify(string $reference): array;
}
