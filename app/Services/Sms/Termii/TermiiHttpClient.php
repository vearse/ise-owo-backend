<?php

namespace App\Services\Sms\Termii;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class TermiiHttpClient
{
    public function sendSms(array $payload): Response
    {
        $url = $this->termiiApiRoot().'/sms/send';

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

    /**
     * Termii routes live under {host}/api/... . If TERMII_BASE_URL is only the host
     * (e.g. https://api.ng.termii.com), appending /sms/number/send yields 404; we normalize to .../api.
     */
    private function termiiApiRoot(): string
    {
        $configured = rtrim((string) config('services.termii.base_url', 'https://api.ng.termii.com/api'), '/');
        if (str_ends_with($configured, '/api')) {
            return $configured;
        }

        return $configured.'/api';
    }
}
