<?php

namespace App\Services\Notifications;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExpoPushClient
{
    /**
     * @param  list<array{to: string, title?: string, body?: string, data?: array<string, mixed>, sound?: string}>  $messages
     */
    public function sendMessages(array $messages): void
    {
        if ($messages === []) {
            return;
        }

        if (app()->environment('testing')) {
            return;
        }

        $url = (string) config('expo.push_api_url');
        $token = config('expo.access_token');

        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];
        if (is_string($token) && $token !== '') {
            $headers['Authorization'] = 'Bearer '.$token;
        }

        foreach (array_chunk($messages, 100) as $chunk) {
            try {
                $response = Http::withHeaders($headers)
                    ->timeout(30)
                    ->post($url, $chunk);

                if (! $response->successful()) {
                    Log::warning('Expo push API non-success', [
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);

                    continue;
                }

                $body = $response->json();
                $data = $body['data'] ?? [];
                if (is_array($data)) {
                    foreach ($data as $item) {
                        if (is_array($item) && (($item['status'] ?? '') === 'error')) {
                            Log::warning('Expo push ticket error', ['item' => $item]);
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::error('Expo push request failed', ['exception' => $e]);
            }
        }
    }

    public static function isValidExpoPushToken(string $token): bool
    {
        return (bool) preg_match('/^(Exponent|Expo)PushToken\[[^\]]+\]$/', $token);
    }
}
