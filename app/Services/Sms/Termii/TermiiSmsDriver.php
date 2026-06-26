<?php

namespace App\Services\Sms\Termii;

use App\Contracts\Sms\SmsDriverInterface;
use App\Services\Sms\SmsMessageContext;
use App\Support\NigerianPhoneNormalizer;
use RuntimeException;

class TermiiSmsDriver implements SmsDriverInterface
{
    public function __construct(
        private TermiiHttpClient $client,
    ) {}

    public function sendMessage(SmsMessageContext $context): void
    {
        $apiKey = config('services.termii.api_key');
        if (! is_string($apiKey) || $apiKey === '') {
            throw new RuntimeException('Termii API key is not configured.');
        }

        $to = $this->formatDestinationForTermii($context->to);

        $from = $context->from ?? config('services.termii.sender_id');
        $channel = config('services.termii.channel', 'dnd');

        if (! is_string($from) || trim($from) === '') {
            throw new RuntimeException(
                'TERMII_SENDER_ID is not configured. Register an alphanumeric sender ID for your Termii application.'
            );
        }

        $response = $this->client->sendSms([
            'api_key' => $apiKey,
            'to' => $to,
            'from' => trim($from),
            'type' => 'plain',
            'sms' => $context->message,
            'channel' => $channel,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Termii SMS request failed: '.$response->body());
        }

        /** @var array<string, mixed>|null $json */
        $json = $response->json();
        $code = is_array($json) ? ($json['code'] ?? null) : null;

        if ($code !== null && $code !== 'ok') {
            $message = is_array($json) && is_string($json['message'] ?? null)
                ? $json['message']
                : 'Termii rejected the message.';

            throw new RuntimeException($message);
        }
    }

    /**
     * Termii expects MSISDN without "+" (e.g. 2348012345678).
     */
    private function formatDestinationForTermii(string $to): string
    {
        $normalized = NigerianPhoneNormalizer::normalize($to);

        return ltrim($normalized, '+');
    }
}
