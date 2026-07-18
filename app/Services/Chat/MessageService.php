<?php

declare(strict_types=1);

namespace App\Services\Chat;

use App\Enums\ChatSystemMessageKey;
use App\Enums\ConversationStatus;
use App\Enums\ConversationType;
use App\Enums\MessageType;
use App\Jobs\BroadcastChatMessage;
use App\Events\Chat\MessagesRead;
use App\Models\Conversation;
use App\Services\Chat\ChatBroadcastService;
use App\Models\Message;
use App\Models\User;
use App\Models\UserSetting;
use App\Notifications\Chat\ChatMessageReceivedNotification;
use App\Services\Notifications\NotificationTopicGate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MessageService
{
    private const IMAGE_LIMIT = 3;

    private const MESSAGES_PAGE_SIZE = 50;

    public function __construct(
        private MessageEncryptionService $encryption,
    ) {}

    public function sendText(Conversation $conversation, User $sender, string $body): Message
    {
        $body = trim($body);
        if ($body === '') {
            throw ValidationException::withMessages(['body' => ['Message cannot be empty.']]);
        }

        if (strlen($body) > 5000) {
            throw ValidationException::withMessages(['body' => ['Message is too long.']]);
        }

        return $this->persistMessage($conversation, $sender, MessageType::Text, $body);
    }

    public function sendImage(Conversation $conversation, User $sender, string $cloudinaryUrl): Message
    {
        $url = trim($cloudinaryUrl);
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw ValidationException::withMessages(['body' => ['A valid image URL is required.']]);
        }

        if (! str_starts_with(strtolower($url), 'https://')) {
            throw ValidationException::withMessages(['body' => ['Image URL must use HTTPS.']]);
        }

        if ($this->countImages($conversation) >= self::IMAGE_LIMIT) {
            throw ValidationException::withMessages(['body' => ['Maximum of 3 images allowed in this conversation.']]);
        }

        return $this->persistMessage($conversation, $sender, MessageType::Image, $url);
    }

    public function insertSystemMessage(Conversation $conversation, ChatSystemMessageKey $key): Message
    {
        return DB::transaction(function () use ($conversation, $key): Message {
            $message = Message::query()->create([
                'conversation_id' => $conversation->id,
                'sender_id' => null,
                'type' => MessageType::System,
                'body' => $key->value,
            ]);

            $conversation->update(['last_message_at' => $message->created_at ?? now()]);

            DB::afterCommit(function () use ($message): void {
                BroadcastChatMessage::dispatchAfterResponse($message->id);
            });

            return $message;
        });
    }

    /**
     * @return Collection<int, Message>
     */
    public function listMessages(Conversation $conversation, ?int $beforeId = null): Collection
    {
        $query = Message::query()
            ->where('conversation_id', $conversation->id)
            ->with('sender')
            ->orderByDesc('id')
            ->limit(self::MESSAGES_PAGE_SIZE);

        if ($beforeId !== null) {
            $query->beforeId($beforeId);
        }

        return $query->get()->reverse()->values();
    }

    public function markRead(Conversation $conversation, User $reader): int
    {
        return DB::transaction(function () use ($conversation, $reader): int {
            $updated = Message::query()
                ->where('conversation_id', $conversation->id)
                ->where('sender_id', '!=', $reader->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            if ((int) $conversation->customer_id === (int) $reader->id) {
                $conversation->update(['customer_unread' => 0]);
            } elseif ((int) $conversation->artisan_id === (int) $reader->id) {
                $conversation->update(['artisan_unread' => 0]);
            }

            $this->forgetUnreadCache((int) $conversation->customer_id);
            $this->forgetUnreadCache((int) $conversation->artisan_id);

            $readAt = now()->toIso8601String();

            DB::afterCommit(function () use ($conversation, $reader, $readAt, $updated): void {
                if ($updated <= 0) {
                    return;
                }

                ChatBroadcastService::publish(new MessagesRead(
                    $conversation->uuid,
                    (int) $reader->id,
                    $readAt,
                ));
            });

            return $updated;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function toBroadcastPayload(Message $message, Conversation $conversation): array
    {
        $message->loadMissing('sender');

        $type = $message->type instanceof MessageType
            ? $message->type
            : MessageType::from((string) $message->type);

        $body = $type === MessageType::System
            ? (string) $message->body
            : $this->decryptBody($message, $conversation);

        return [
            'uuid' => $message->uuid,
            'type' => $type->value,
            'body' => $body,
            'sender_id' => $message->sender_id,
            'sender_name' => $message->sender?->name,
            'read_at' => $message->read_at?->toIso8601String(),
            'created_at' => $message->created_at?->toIso8601String(),
        ];
    }

    public function decryptBody(Message $message, Conversation $conversation): string
    {
        return $this->encryption->decryptMessage($message, $conversation);
    }

    public function countImages(Conversation $conversation): int
    {
        return Message::query()
            ->where('conversation_id', $conversation->id)
            ->where('type', MessageType::Image->value)
            ->count();
    }

    public function unreadTotalForUser(int $userId): int
    {
        return (int) Cache::remember(
            $this->unreadCacheKey($userId),
            30,
            fn (): int => (int) Conversation::query()
                ->where(fn ($q) => $q->where('customer_id', $userId)->orWhere('artisan_id', $userId))
                ->where('type', \App\Enums\ConversationType::Job->value)
                ->where('status', ConversationStatus::Active->value)
                ->get()
                ->sum(fn (Conversation $c) => $c->unreadForUser($userId)),
        );
    }

    private function persistMessage(
        Conversation $conversation,
        User $sender,
        MessageType $type,
        string $plaintextBody,
    ): Message {
        $this->assertConversationActive($conversation);

        return DB::transaction(function () use ($conversation, $sender, $type, $plaintextBody): Message {
            $conversation->loadMissing('key');

            $storedBody = $type === MessageType::System
                ? $plaintextBody
                : $this->encryption->encryptForConversation($conversation, $plaintextBody);

            $message = Message::query()->create([
                'conversation_id' => $conversation->id,
                'sender_id' => $sender->id,
                'type' => $type,
                'body' => $storedBody,
            ]);

            $recipientId = (int) $conversation->customer_id === (int) $sender->id
                ? (int) $conversation->artisan_id
                : (int) $conversation->customer_id;

            $unreadColumn = (int) $conversation->customer_id === $recipientId
                ? 'customer_unread'
                : 'artisan_unread';

            $conversation->update([
                'last_message_at' => $message->created_at ?? now(),
            ]);
            $conversation->increment($unreadColumn);
            $conversation->refresh();

            $this->forgetUnreadCache($recipientId);
            $this->forgetUnreadCache((int) $sender->id);

            DB::afterCommit(function () use ($conversation, $message, $recipientId): void {
                BroadcastChatMessage::dispatchAfterResponse($message->id);

                // Pre-booking inquiries notify via PreBookingInquiryService.
                if ($conversation->isPreBooking()) {
                    return;
                }

                $recipient = User::query()->find($recipientId);
                if ($recipient instanceof User) {
                    NotificationTopicGate::notify(
                        $recipient,
                        UserSetting::NOTIFICATION_CHAT_MESSAGES,
                        new ChatMessageReceivedNotification($conversation, $message),
                    );
                }
            });

            return $message->load('sender');
        });
    }

    private function assertConversationActive(Conversation $conversation): void
    {
        $status = $conversation->status instanceof ConversationStatus
            ? $conversation->status
            : ConversationStatus::from((string) $conversation->status);

        if ($status !== ConversationStatus::Active) {
            throw ValidationException::withMessages([
                'conversation' => ['This conversation is not open for new messages.'],
            ]);
        }
    }

    private function unreadCacheKey(int $userId): string
    {
        return "chat:unread_total:{$userId}";
    }

    private function forgetUnreadCache(int $userId): void
    {
        Cache::forget($this->unreadCacheKey($userId));
    }
}
