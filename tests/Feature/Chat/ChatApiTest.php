<?php

declare(strict_types=1);

namespace Tests\Feature\Chat;

use App\Enums\ConversationStatus;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\MessageType;
use App\Enums\UserType;
use App\Models\AppSetting;
use App\Models\ArtisanAvailability;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Conversation;
use App\Models\Country;
use App\Models\Job;
use App\Models\JobDispatch;
use App\Models\Lga;
use App\Models\Message;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServicePackage;
use App\Models\State;
use App\Models\User;
use App\Models\UserLocation;
use App\Services\Chat\MessageEncryptionService;
use App\Services\Chat\MessageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\Support\SeedsChatConversation;
use Tests\TestCase;

class ChatApiTest extends TestCase
{
    use RefreshDatabase;
    use SeedsChatConversation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_conversation_opens_when_artisan_accepts(): void
    {
        $data = $this->seedAcceptedJobWithConversation();

        $this->assertDatabaseHas('conversations', [
            'job_id' => $data['job']->id,
            'status' => ConversationStatus::Active->value,
        ]);
        $this->assertDatabaseHas('conversation_keys', [
            'conversation_id' => $data['conversation']->id,
        ]);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $data['conversation']->id,
            'type' => MessageType::System->value,
            'body' => 'job.accepted',
        ]);
    }

    public function test_text_message_is_encrypted_at_rest_and_returned_plain(): void
    {
        $data = $this->seedAcceptedJobWithConversation();

        Sanctum::actingAs($data['customer']);

        $response = $this->postJson("/api/v1/conversations/{$data['conversation']->uuid}/messages", [
            'type' => 'text',
            'body' => 'Hello artisan',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.body', 'Hello artisan')
            ->assertJsonPath('data.type', 'text');

        $stored = Message::query()
            ->where('conversation_id', $data['conversation']->id)
            ->where('type', MessageType::Text->value)
            ->firstOrFail();

        $this->assertNotSame('Hello artisan', $stored->body);

        $encryption = app(MessageEncryptionService::class);
        $decrypted = $encryption->decryptMessage($stored, $data['conversation']->fresh(['key']));
        $this->assertSame('Hello artisan', $decrypted);
    }

    public function test_non_participant_cannot_send(): void
    {
        $data = $this->seedAcceptedJobWithConversation();
        $stranger = User::factory()->create(['user_type' => UserType::User]);

        Sanctum::actingAs($stranger);

        $this->postJson("/api/v1/conversations/{$data['conversation']->uuid}/messages", [
            'type' => 'text',
            'body' => 'Intruder',
        ])->assertForbidden();
    }

    public function test_closed_conversation_rejects_messages(): void
    {
        $data = $this->seedAcceptedJobWithConversation();

        $data['conversation']->update([
            'status' => ConversationStatus::Closed,
            'closed_at' => now(),
        ]);

        Sanctum::actingAs($data['customer']);

        $this->postJson("/api/v1/conversations/{$data['conversation']->uuid}/messages", [
            'type' => 'text',
            'body' => 'Too late',
        ])->assertForbidden();
    }

    public function test_unread_count_increments_and_resets_on_read(): void
    {
        $data = $this->seedAcceptedJobWithConversation();
        $messages = app(MessageService::class);

        $messages->sendText($data['conversation'], $data['customer'], 'Ping');

        $data['conversation']->refresh();
        $this->assertSame(1, $data['conversation']->artisan_unread);

        Sanctum::actingAs($data['artisan']);

        $this->postJson("/api/v1/conversations/{$data['conversation']->uuid}/read")->assertOk();

        $data['conversation']->refresh();
        $this->assertSame(0, $data['conversation']->artisan_unread);

        $this->getJson('/api/v1/conversations/unread-total')
            ->assertOk()
            ->assertJsonPath('data.total', 0);
    }

    public function test_image_limit_enforced(): void
    {
        $data = $this->seedAcceptedJobWithConversation();
        $messages = app(MessageService::class);

        foreach (range(1, 3) as $i) {
            $messages->sendImage(
                $data['conversation']->fresh(),
                $data['customer'],
                "https://res.cloudinary.com/demo/image/upload/v1/chat/test{$i}.jpg",
            );
        }

        Sanctum::actingAs($data['customer']);

        $this->postJson("/api/v1/conversations/{$data['conversation']->uuid}/messages", [
            'type' => 'image',
            'body' => 'https://res.cloudinary.com/demo/image/upload/v1/chat/test4.jpg',
        ])->assertStatus(422);
    }

    public function test_messages_can_be_listed_after_send(): void
    {
        $data = $this->seedAcceptedJobWithConversation();

        Sanctum::actingAs($data['customer']);

        $this->postJson("/api/v1/conversations/{$data['conversation']->uuid}/messages", [
            'type' => 'text',
            'body' => 'Stored and listed',
        ])->assertCreated();

        Sanctum::actingAs($data['artisan']);

        $this->getJson("/api/v1/conversations/{$data['conversation']->uuid}/messages")
            ->assertOk()
            ->assertJsonFragment(['body' => 'Stored and listed', 'type' => 'text']);
    }

    public function test_job_show_includes_chat_available_when_accepted(): void
    {
        $data = $this->seedAcceptedJobWithConversation();

        Sanctum::actingAs($data['customer']);

        $this->getJson("/api/v1/jobs/{$data['job']->uuid}")
            ->assertOk()
            ->assertJsonPath('data.chat_available', true)
            ->assertJsonPath('data.conversation_uuid', $data['conversation']->uuid);
    }

    public function test_for_job_endpoint_ensures_conversation_when_eligible(): void
    {
        $data = $this->seedAcceptedJobWithConversation();

        Sanctum::actingAs($data['customer']);

        $this->getJson("/api/v1/jobs/{$data['job']->uuid}/conversation")
            ->assertOk()
            ->assertJsonPath('data.uuid', $data['conversation']->uuid)
            ->assertJsonPath('data.job_uuid', $data['job']->uuid);
    }

    public function test_for_job_endpoint_rejects_before_configured_status(): void
    {
        $data = $this->seedAcceptedJobWithConversation();

        AppSetting::putString(AppSetting::KEY_CHAT_OPEN_AT_JOB_STATUS, JobStatus::OnTheWay->value);

        $data['job']->update(['status' => JobStatus::Accepted]);

        Sanctum::actingAs($data['customer']);

        $this->getJson("/api/v1/jobs/{$data['job']->uuid}/conversation")
            ->assertForbidden()
            ->assertJsonPath('data.chat_available', false)
            ->assertJsonPath('data.open_at_status', JobStatus::OnTheWay->value);
    }

    public function test_job_status_changes_create_centered_system_messages(): void
    {
        $data = $this->seedAcceptedJobWithConversation();
        $jobUuid = $data['job']->uuid;
        $conversationUuid = $data['conversation']->uuid;

        Sanctum::actingAs($data['artisan']);
        $this->postJson("/api/v1/artisan/jobs/{$jobUuid}/start")->assertOk();

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $data['conversation']->id,
            'type' => MessageType::System->value,
            'body' => 'artisan.on_the_way',
        ]);

        Sanctum::actingAs($data['customer']);
        $this->getJson("/api/v1/conversations/{$conversationUuid}/messages")
            ->assertOk()
            ->assertJsonFragment(['type' => 'system', 'body' => 'artisan.on_the_way']);

        Sanctum::actingAs($data['artisan']);
        $this->postJson("/api/v1/artisan/jobs/{$jobUuid}/arrived")->assertOk();

        Sanctum::actingAs($data['customer']);
        $this->postJson("/api/v1/jobs/{$jobUuid}/acknowledge-work-started")->assertOk();

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $data['conversation']->id,
            'type' => MessageType::System->value,
            'body' => 'job.started',
        ]);

        $this->postJson("/api/v1/jobs/{$jobUuid}/confirm-complete")->assertOk();

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $data['conversation']->id,
            'type' => MessageType::System->value,
            'body' => 'job.completed',
        ]);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $data['conversation']->id,
            'type' => MessageType::System->value,
            'body' => 'conversation.wind_down',
        ]);

        $data['conversation']->refresh();
        $this->assertNotNull($data['conversation']->wind_down_until);

        Sanctum::actingAs($data['customer']);
        $this->getJson("/api/v1/jobs/{$jobUuid}")
            ->assertOk()
            ->assertJsonPath('data.chat_available', true);

        $this->travel(4)->hours();

        $freshJob = \App\Models\Job::query()->where('uuid', $jobUuid)->first();
        dump([
            'status' => $freshJob->status->value,
            'completed_at' => (string) $freshJob->completed_at,
            'recurring_plan_id' => $freshJob->recurring_plan_id,
            'now' => (string) now(),
            'chat_available' => $this->getJson("/api/v1/jobs/{$jobUuid}")->json('data.chat_available'),
        ]);

        $this->getJson("/api/v1/jobs/{$jobUuid}")
            ->assertOk()
            ->assertJsonPath('data.chat_available', false);
    }
}
