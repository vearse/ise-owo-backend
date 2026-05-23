<?php

namespace App\Services\Sms\Sendchamp;

use App\Contracts\Sms\SmsDriverInterface;
use App\Services\Sms\SmsMessageContext;
use App\Support\NigerianPhoneNormalizer;
use RuntimeException;

class SendchampSmsDriver implements SmsDriverInterface
{
    public function __construct(
        private SendchampHttpClient $client,
    ) {}

    public function sendMessage(SmsMessageContext $context): void
    {
        $apiKey = config('services.sendchamp.api_key');
        if (! is_string($apiKey) || $apiKey === '') {
            throw new RuntimeException('Sendchamp API key is not configured.');
        }

        $senderName = $context->from ?? config('services.sendchamp.sender_name');
        if (! is_string($senderName) || trim($senderName) === '') {
            throw new RuntimeException(
                'SENDCHAMP_SENDER_NAME is not configured. Register an alphanumeric sender ID for your Sendchamp application.'
            );
        }

        $to = $this->formatDestinationForSendchamp($context->to);

        $response = $this->client->sendSms([
            'to' => [$to],
            'message' => $context->message,
            'sender_name' => trim($senderName),
            'route' => config('services.sendchamp.route', 'international'),
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Sendchamp SMS request failed: '.$response->body());
        }

        /** @var array<string, mixed>|null $json */
        $json = $response->json();

        // Sendchamp returns success in various formats; check for status or code field
        $success = false;
        if (is_array($json)) {
            $code = $json['code'] ?? null;
            $success = ($json['success'] ?? false) === true
                || ($json['status'] ?? '') === 'success'
                || $code === '200'
                || $code === 200;
        }

        if (! $success) {
            $message = is_array($json) && is_string($json['message'] ?? null)
                ? $json['message']
                : 'Sendchamp rejected the message.';

            throw new RuntimeException($message);
        }
    }

    /**
     * Sendchamp expects MSISDN without "+" (e.g. 2348012345678).
     */
    private function formatDestinationForSendchamp(string $to): string
    {
        $normalized = NigerianPhoneNormalizer::normalize($to);

        return ltrim($normalized, '+');
    }
}
