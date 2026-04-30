<?php

namespace App\Services\Sms;

use App\Contracts\Sms\SmsDriverInterface;

class SmsService
{
    public function __construct(
        private SmsDriverInterface $driver,
    ) {}

    /**
     * @throws \RuntimeException
     */
    public function sendMessage(SmsMessageContext $context): void
    {
        $this->driver->sendMessage($context);
    }
}
