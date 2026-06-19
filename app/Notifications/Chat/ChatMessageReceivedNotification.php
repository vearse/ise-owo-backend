<?php

declare(strict_types=1);

namespace App\Notifications\Chat;

use App\Enums\MessageType;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\Chat\MessageService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class ChatMessageReceivedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Conversation $conversation,
        public Message $message,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'expo'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return $this->payload($notifiable);
    }

    /**
     * @return array{title: string, body: string, data: array<string, mixed>}
     */
    public function toExpo(object $notifiable): array
    {
        $p = $this->payload($notifiable);

        return [
            'title' => $p['title'],
            'body' => $p['body'],
            'data' => $p,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(object $notifiable): array
    {
        $this->conversation->loadMissing(['job', 'customer', 'artisan']);
        $this->message->loadMissing('sender');

        $senderName = trim((string) ($this->message->sender?->name ?? ''));
        if ($senderName === '') {
            $senderName = 'Someone';
        }

        $type = $this->message->type instanceof MessageType
            ? $this->message->type
            : MessageType::from((string) $this->message->type);

        $preview = match ($type) {
            MessageType::Image => 'Sent a photo',
            MessageType::Text => $this->textPreview(),
            default => 'New message',
        };

        return [
            'kind' => 'chat_message_received',
            'title' => $senderName,
            'body' => $preview,
            'sender_name' => $senderName,
            'sender_id' => $this->message->sender_id,
            'conversation_uuid' => $this->conversation->uuid,
            'job_uuid' => $this->conversation->job?->uuid,
            'message_uuid' => $this->message->uuid,
            'deep_link' => $this->conversation->job
                ? '/job/'.$this->conversation->job->uuid.'/chat'
                : null,
        ];
    }

    private function textPreview(): string
    {
        try {
            $plain = app(MessageService::class)->decryptBody($this->message, $this->conversation);
            $plain = trim(preg_replace('/\s+/', ' ', $plain) ?? '');

            return $plain === '' ? 'Sent a message' : Str::limit($plain, 120);
        } catch (\Throwable) {
            return 'Sent a message';
        }
    }
}
