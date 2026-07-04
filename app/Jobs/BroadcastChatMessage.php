<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Events\Chat\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\Chat\ChatBroadcastService;
use App\Services\Chat\MessageService;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/** Publishes decrypted payload to Soketi after the HTTP response is sent. */
class BroadcastChatMessage
{
    use Queueable;

    public function __construct(
        public int $messageId,
    ) {}

    public function handle(MessageService $messages): void
    {
        try {
            $message = Message::query()
                ->with(['sender', 'conversation.key'])
                ->find($this->messageId);

            if (! $message instanceof Message) {
                return;
            }

            $conversation = $message->conversation;
            if (! $conversation instanceof Conversation) {
                return;
            }

            $payload = $messages->toBroadcastPayload($message, $conversation);

            ChatBroadcastService::publish(new MessageSent($conversation->uuid, $payload));
        } catch (\Throwable $e) {
            Log::warning('Chat broadcast job failed', [
                'message_id' => $this->messageId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
