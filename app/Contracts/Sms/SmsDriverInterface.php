<?php

namespace App\Contracts\Sms;

use App\Services\Sms\SmsMessageContext;

interface SmsDriverInterface
{
    public function sendMessage(SmsMessageContext $context): void;
}
