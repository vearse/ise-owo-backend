<?php

declare(strict_types=1);

namespace App\Notifications\PreBooking;

use App\Enums\MessageType;
use App\Models\Message;
use App\Models\PreBookingInquiry;
use App\Services\Chat\MessageService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class PreBookingMessageReceivedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public PreBookingInquiry $inquiry,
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
        $this->inquiry->loadMissing(['customer', 'artisan', 'conversation']);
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
            'kind' => 'pre_booking_message_received',
            'title' => $senderName,
            'body' => $preview,
            'inquiry_uuid' => $this->inquiry->uuid,
            'conversation_uuid' => $this->inquiry->conversation?->uuid,
            'message_uuid' => $this->message->uuid,
        ];
    }

    private function textPreview(): string
    {
        $conversation = $this->inquiry->conversation;
        if ($conversation === null) {
            return 'New message';
        }

        try {
            $plain = app(MessageService::class)->decryptBody($this->message, $conversation);
        } catch (\Throwable) {
            return 'New message';
        }

        return Str::limit(trim($plain), 120);
    }
}
