<?php

namespace App\Services\Sms\Termii;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class TermiiHttpClient
{
    public function sendSms(array $payload): Response
    {
        $url = rtrim((string) config('services.termii.base_url', 'https://api.ng.termii.com/api'), '/').'/sms/send';

        return Http::asJson()
            ->acceptJson()
            ->timeout($this->timeoutSeconds())
            ->connectTimeout(10)
            ->post($url, $payload);
    }

    private function timeoutSeconds(): float
    {
        $ms = (int) config('services.termii.timeout_ms', 30000);

        return max(1.0, $ms / 1000);
    }
}
