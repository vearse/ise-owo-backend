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
        return $this->initializeTransaction(
            email: $email,
            amountKobo: $amountKobo,
            reference: $reference,
            metadata: $metadata,
            callbackUrl: $callbackUrl,
            channels: null,
        );
    }

    /**
     * Card-only checkout used to capture a reusable authorization (save card).
     *
     * @param  array<string, mixed>  $metadata
     * @return array{reference: string, authorization_url: string, access_code?: string|null}
     */
    public function initializeCardAuthorization(
        string $email,
        int $amountKobo,
        string $reference,
        array $metadata = [],
        ?string $callbackUrl = null,
    ): array {
        return $this->initializeTransaction(
            email: $email,
            amountKobo: $amountKobo,
            reference: $reference,
            metadata: $metadata,
            callbackUrl: $callbackUrl,
            channels: ['card'],
        );
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @param  list<string>|null  $channels
     * @return array{reference: string, authorization_url: string, access_code?: string|null}
     */
    private function initializeTransaction(
        string $email,
        int $amountKobo,
        string $reference,
        array $metadata = [],
        ?string $callbackUrl = null,
        ?array $channels = null,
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

        if ($channels !== null) {
            $body['channels'] = $channels;
        }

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
        $authorization = is_array($data['authorization'] ?? null) ? $data['authorization'] : null;

        return [
            'status' => (string) ($data['status'] ?? 'failed'),
            'amount_kobo' => (int) ($data['amount'] ?? 0),
            'reference' => (string) ($data['reference'] ?? $reference),
            'paid_at' => isset($data['paid_at']) ? (string) $data['paid_at'] : null,
            'authorization' => $authorization,
            'customer_email' => is_array($data['customer'] ?? null)
                ? (string) ($data['customer']['email'] ?? '')
                : '',
            'raw' => $response->json(),
        ];
    }

    /**
     * Charge a previously authorized reusable card.
     *
     * @return array{status: string, amount_kobo: int, reference: string, paid_at?: string|null, raw: mixed}
     */
    public function chargeAuthorization(
        string $authorizationCode,
        string $email,
        int $amountKobo,
        string $reference,
        array $metadata = [],
    ): array {
        $secret = (string) config('services.paystack.secret');
        if ($secret === '') {
            throw new RuntimeException('Paystack is not configured.');
        }

        $response = Http::withToken($secret)
            ->acceptJson()
            ->post(self::BASE_URL.'/transaction/charge_authorization', [
                'authorization_code' => $authorizationCode,
                'email' => $email !== '' ? $email : 'customer@iseowo.com',
                'amount' => $amountKobo,
                'reference' => $reference,
                'currency' => 'NGN',
                'metadata' => $metadata,
            ]);

        if (! $response->successful() || ! ($response->json('status') === true)) {
            throw ValidationException::withMessages([
                'paystack' => [$response->json('message') ?? 'Could not charge saved card.'],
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
