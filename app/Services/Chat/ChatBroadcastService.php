<?php

declare(strict_types=1);

namespace App\Services\Chat;

use Illuminate\Support\Facades\Log;

/** Best-effort Soketi publish — failures must not break HTTP responses (e.g. job complete). */
final class ChatBroadcastService
{
    public static function publish(object $event): void
    {
        try {
            // Hold the PendingBroadcast until destruct runs inside this try block (not after it).
            $pending = broadcast($event);
            unset($pending);
        } catch (\Throwable $e) {
            Log::warning('Chat realtime broadcast failed', [
                'event' => $event::class,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
