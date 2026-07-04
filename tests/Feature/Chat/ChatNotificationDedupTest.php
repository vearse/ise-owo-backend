<?php

declare(strict_types=1);

namespace Tests\Feature\Chat;

use App\Notifications\Chat\ChatMessageReceivedNotification;
use App\Services\Chat\MessageService;
use App\Services\Notifications\PersistInboxThenPushNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Bus;
use Tests\Support\SeedsChatConversation;
use Tests\TestCase;

class ChatNotificationDedupTest extends TestCase
{
    use RefreshDatabase;
    use SeedsChatConversation;

    public function test_unread_chat_inbox_row_is_updated_not_duplicated_on_send(): void
    {
        Bus::fake();

        $data = $this->seedAcceptedJobWithConversation();
        $customer = $data['customer'];
        $recipient = $data['artisan'];
        $conversation = $data['conversation'];
        $messages = app(MessageService::class);

        $messageOne = $messages->sendText($conversation, $customer, 'First ping');
        $messageTwo = $messages->sendText($conversation->fresh(), $customer, 'Second ping');

        $this->assertSame(
            1,
            DatabaseNotification::query()
                ->where('notifiable_id', $recipient->id)
                ->where('type', ChatMessageReceivedNotification::class)
                ->count(),
        );

        $row = $recipient->fresh()->notifications()->first();
        $this->assertInstanceOf(DatabaseNotification::class, $row);
        $payload = $row->data;
        $this->assertIsArray($payload);
        $this->assertSame($messageTwo->uuid, $payload['message_uuid'] ?? null);
        $this->assertSame($conversation->uuid, $payload['conversation_uuid'] ?? null);
        $this->assertSame($customer->name, $payload['sender_name'] ?? null);
        $this->assertSame($customer->name, $payload['title'] ?? null);
        $this->assertSame('Second ping', $payload['body'] ?? null);
        $this->assertNotSame($messageOne->uuid, $payload['message_uuid'] ?? null);
    }

    public function test_dedup_helper_updates_existing_unread_row(): void
    {
        Bus::fake();

        $data = $this->seedAcceptedJobWithConversation();
        $recipient = $data['artisan'];
        $conversation = $data['conversation'];
        $messages = app(MessageService::class);

        $first = $messages->sendText($conversation, $data['customer'], 'Hello');

        PersistInboxThenPushNotifier::sendChatMessage(
            $recipient,
            new ChatMessageReceivedNotification(
                $conversation,
                $messages->sendText($conversation->fresh(), $data['customer'], 'Again'),
            ),
        );

        $this->assertSame(1, $recipient->fresh()->unreadNotifications()->count());
        $payload = $recipient->fresh()->notifications()->first()?->data;
        $this->assertIsArray($payload);
        $this->assertNotSame($first->uuid, $payload['message_uuid'] ?? null);
    }
}
