<?php

declare(strict_types=1);

namespace App\Notifications\Chat;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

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
        return $this->payload();
    }

    /**
     * @return array{title: string, body: string, data: array<string, mixed>}
     */
    public function toExpo(object $notifiable): array
    {
        $p = $this->payload();

        return [
            'title' => $p['title'],
            'body' => $p['body'],
            'data' => $p,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $this->conversation->loadMissing('job');

        return [
            'kind' => 'chat_message_received',
            'title' => 'New message',
            'body' => 'You have a new message on your booking.',
            'conversation_uuid' => $this->conversation->uuid,
            'job_uuid' => $this->conversation->job?->uuid,
            'message_uuid' => $this->message->uuid,
            'deep_link' => $this->conversation->job
                ? '/job/'.$this->conversation->job->uuid.'/chat'
                : null,
        ];
    }
}
