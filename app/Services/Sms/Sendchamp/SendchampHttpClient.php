<?php

namespace App\Services\Sms\Sendchamp;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class SendchampHttpClient
{
    public function sendSms(array $payload): Response
    {
        $url = 'https://api.sendchamp.com/api/v1/sms/send';
        $apiKey = config('services.sendchamp.api_key');

        return Http::asJson()
            ->acceptJson()
            ->withHeader('Authorization', "Bearer {$apiKey}")
            ->timeout($this->timeoutSeconds())
            ->connectTimeout(10)
            ->post($url, $payload);
    }

    private function timeoutSeconds(): float
    {
        $ms = (int) config('services.sendchamp.timeout_ms', 30000);

        return max(1.0, $ms / 1000);
    }
}
