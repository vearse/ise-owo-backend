<?php

namespace App\Services\Sms;

final readonly class SmsMessageContext
{
    public function __construct(
        public string $to,
        public string $message,
        public ?string $from = null,
    ) {}
}
