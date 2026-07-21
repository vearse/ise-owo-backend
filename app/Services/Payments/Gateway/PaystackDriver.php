<?php

namespace App\Services\Payments\Gateway;

use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PaystackDriver implements PaymentGatewayDriver
{
    private const BASE_URL = 'https://api.paystack.co';

    public function initializeTopUp(
        string $email,
        int $amountKobo,
        string $reference,
        array $metadata = [],
        ?string $callbackUrl = null,
    ): array {
        $secret = (string) config('services.paystack.secret');
        if ($secret === '') {
            throw new RuntimeException('Paystack is not configured.');
        }

        $body = [
            'email' => $email !== '' ? $email : 'customer@iseowo.com',
            'amount' => $amountKobo,
            'reference' => $reference,
            'currency' => 'NGN',
            'metadata' => $metadata,
        ];

        $callbackBase = $callbackUrl !== null && trim($callbackUrl) !== ''
            ? trim($callbackUrl)
            : (string) config('payments.top_up_callback_url', '');
        if ($callbackBase !== '') {
            $body['callback_url'] = rtrim($callbackBase, '/').'?reference='.urlencode($reference);
        }

        $response = Http::withToken($secret)
            ->acceptJson()
            ->post(self::BASE_URL.'/transaction/initialize', $body);

        if (! $response->successful() || ! ($response->json('status') === true)) {
            throw ValidationException::withMessages([
                'paystack' => [$response->json('message') ?? 'Could not initialize payment.'],
            ]);
        }

        $data = $response->json('data') ?? [];

        return [
            'reference' => (string) ($data['reference'] ?? $reference),
            'authorization_url' => (string) ($data['authorization_url'] ?? ''),
            'access_code' => isset($data['access_code']) ? (string) $data['access_code'] : null,
        ];
    }

    public function verify(string $reference): array
    {
        $secret = (string) config('services.paystack.secret');
        if ($secret === '') {
            throw new RuntimeException('Paystack is not configured.');
        }

        $response = Http::withToken($secret)
            ->acceptJson()
            ->get(self::BASE_URL.'/transaction/verify/'.urlencode($reference));

        if (! $response->successful() || ! ($response->json('status') === true)) {
            throw ValidationException::withMessages([
                'paystack' => [$response->json('message') ?? 'Payment verification failed.'],
            ]);
        }

        $data = $response->json('data') ?? [];

        return [
            'status' => (string) ($data['status'] ?? 'failed'),
            'amount_kobo' => (int) ($data['amount'] ?? 0),
            'reference' => (string) ($data['reference'] ?? $reference),
            'paid_at' => isset($data['paid_at']) ? (string) $data['paid_at'] : null,
            'raw' => $response->json(),
        ];
    }

    public static function verifyWebhookSignature(string $payload, ?string $signature): bool
    {
        $secret = (string) config('services.paystack.secret');
        if ($secret === '' || $signature === null || $signature === '') {
            return false;
        }

        $computed = hash_hmac('sha512', $payload, $secret);

        return hash_equals($computed, $signature);
    }
}
