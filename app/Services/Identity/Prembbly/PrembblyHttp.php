<?php

namespace App\Services\Identity\Prembbly;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

final class PrembblyHttp
{
    public function verifyNinBasic(string $nin): Response
    {
        return $this->client()->post('/verification/vnin-basic', [
            'number' => $nin,
        ]);
    }

    public function lookupBankAccount(string $accountNumber, string $bankCode): Response
    {
        return $this->client()->post('/verification/bank_account/basic', [
            'number' => $accountNumber,
            'bank_code' => $bankCode,
        ]);
    }

    private function client(): \Illuminate\Http\Client\PendingRequest
    {
        $base = rtrim((string) config('services.prembbly.base_url', 'https://api.prembly.com'), '/');
        $apiKey = (string) config('services.prembbly.api_key', '');
        $appId = (string) config('services.prembbly.app_id', '');

        $headers = [
            'x-api-key' => $apiKey,
            'Accept' => 'application/json',
        ];

        if ($appId !== '') {
            $headers['app-id'] = $appId;
        }

        return Http::baseUrl($base)
            ->withHeaders($headers)
            ->acceptJson()
            ->asJson()
            ->timeout(45);
    }
}
