<?php

namespace App\Services\Payments\Gateway;

use InvalidArgumentException;

class PaymentGatewayManager
{
    public function driver(?string $name = null): PaymentGatewayDriver
    {
        $name = $name ?? (string) config('payments.default_driver', 'paystack');

        return match ($name) {
            'paystack' => app(PaystackDriver::class),
            default => throw new InvalidArgumentException("Unsupported payment driver [{$name}]."),
        };
    }
}
