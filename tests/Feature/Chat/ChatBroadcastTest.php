<?php

declare(strict_types=1);

namespace Tests\Feature\Chat;

use App\Events\Chat\MessageSent;
use App\Events\Chat\MessagesRead;
use App\Jobs\BroadcastChatMessage;
use App\Models\User;
use App\Services\Chat\MessageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\Support\SeedsChatConversation;
use Tests\TestCase;

class ChatBroadcastTest extends TestCase
{
    use RefreshDatabase;
    use SeedsChatConversation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    private function usePusherBroadcasterForAuth(): void
    {
        config([
            'broadcasting.default' => 'pusher',
            'broadcasting.connections.pusher.key' => 'test-key',
            'broadcasting.connections.pusher.secret' => 'test-secret',
            'broadcasting.connections.pusher.app_id' => 'test-app',
            'broadcasting.connections.pusher.options.cluster' => 'mt1',
            'broadcasting.connections.pusher.options.host' => '127.0.0.1',
            'broadcasting.connections.pusher.options.port' => 6001,
            'broadcasting.connections.pusher.options.scheme' => 'http',
            'broadcasting.connections.pusher.options.useTLS' => false,
        ]);
    }

    public function test_conversation_participant_authorization_logic(): void
    {
        $data = $this->seedAcceptedJobWithConversation();

        $this->assertTrue($data['conversation']->isParticipant((int) $data['customer']->id));
        $this->assertTrue($data['conversation']->isParticipant((int) $data['artisan']->id));
        $this->assertFalse($data['conversation']->isParticipant((int) User::factory()->create()->id));
    }

    public function test_non_participant_cannot_authorize_private_conversation_channel(): void
    {
        $data = $this->seedAcceptedJobWithConversation();
        $this->usePusherBroadcasterForAuth();
        $stranger = User::factory()->create();

        $token = $stranger->createToken('mobile')->plainTextToken;

        $this->post('/api/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-conversation.'.$data['conversation']->uuid,
        ], [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ])->assertForbidden();
    }

    public function test_sending_message_dispatches_broadcast_job(): void
    {
        Bus::fake([BroadcastChatMessage::class]);

        $data = $this->seedAcceptedJobWithConversation();

        Sanctum::actingAs($data['customer']);

        $this->postJson("/api/v1/conversations/{$data['conversation']->uuid}/messages", [
            'type' => 'text',
            'body' => 'Realtime please',
        ])->assertCreated();

        Bus::assertDispatched(BroadcastChatMessage::class);
    }

    public function test_mark_read_broadcasts_messages_read_event(): void
    {
        Event::fake([MessagesRead::class]);

        $data = $this->seedAcceptedJobWithConversation();
        $messages = app(MessageService::class);
        $messages->sendText($data['conversation'], $data['customer'], 'Ping');

        Sanctum::actingAs($data['artisan']);

        $this->postJson("/api/v1/conversations/{$data['conversation']->uuid}/read")->assertOk();

        Event::assertDispatched(MessagesRead::class, function (MessagesRead $event) use ($data): bool {
            return $event->conversationUuid === $data['conversation']->uuid
                && $event->readerId === (int) $data['artisan']->id;
        });
    }

    public function test_broadcast_job_emits_message_sent_with_decrypted_body(): void
    {
        Event::fake([MessageSent::class]);

        $data = $this->seedAcceptedJobWithConversation();
        $message = app(MessageService::class)->sendText(
            $data['conversation'],
            $data['customer'],
            'Hello over the wire',
        );

        (new BroadcastChatMessage($message->id))->handle(app(MessageService::class));

        Event::assertDispatched(MessageSent::class, function (MessageSent $event): bool {
            return ($event->message['body'] ?? '') === 'Hello over the wire'
                && ($event->message['type'] ?? '') === 'text';
        });
    }
}
