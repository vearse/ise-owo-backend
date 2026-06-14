<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Events\Chat\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\Chat\MessageService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class BroadcastChatMessage implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $messageId,
    ) {}

    public function handle(MessageService $messages): void
    {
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

        broadcast(new MessageSent($conversation->uuid, $payload));
    }
}
