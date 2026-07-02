<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\Support\SeedsChatConversation;
use Tests\TestCase;

final class ChatAttachmentDirectUploadTest extends TestCase
{
    use RefreshDatabase;
    use SeedsChatConversation;

    protected function setUp(): void
    {
        parent::setUp();
        /** @var array<string, mixed> $fresh */
        $fresh = require config_path('cloudinary_uploads.php');
        config(['cloudinary_uploads' => $fresh]);
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_confirm_chat_attachment_links_media_to_conversation(): void
    {
        config(['services.cloudinary.cloud' => 'testcloud']);

        $prefix = config('cloudinary_uploads.contexts.chat_attachment.public_id_prefix');
        $this->assertIsString($prefix);
        $this->assertNotSame('', $prefix);

        $data = $this->seedAcceptedJobWithConversation();
        Sanctum::actingAs($data['customer']);

        $publicId = $prefix.'/chat-upload-unit-test';
        $secureUrl = 'https://res.cloudinary.com/testcloud/image/upload/v1/'.$publicId.'.jpg';

        $response = $this->postJson('/api/v1/uploads/confirm', [
            'context' => 'chat_attachment',
            'conversation_uuid' => $data['conversation']->uuid,
            'public_id' => $publicId,
            'secure_url' => $secureUrl,
            'bytes' => 1000,
            'resource_type' => 'image',
            'format' => 'jpg',
        ], [
            'Idempotency-Key' => 'chat-attachment-test-'.uniqid('', true),
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.secure_url', $secureUrl);
        $response->assertJsonPath('data.conversation_uuid', $data['conversation']->uuid);
        $response->assertJsonPath('data.media.secure_url', $secureUrl);

        $this->assertDatabaseHas('media', [
            'context' => 'chat_attachment',
            'subject_type' => Conversation::class,
            'subject_id' => $data['conversation']->id,
            'uploaded_by' => $data['customer']->id,
        ]);

        $media = Media::query()->first();
        $this->assertNotNull($media);
    }

    public function test_confirm_chat_attachment_rejects_non_participant(): void
    {
        config(['services.cloudinary.cloud' => 'testcloud']);

        $prefix = config('cloudinary_uploads.contexts.chat_attachment.public_id_prefix');
        $this->assertIsString($prefix);

        $data = $this->seedAcceptedJobWithConversation();
        $outsider = User::factory()->create();
        Sanctum::actingAs($outsider);

        $publicId = $prefix.'/chat-upload-outsider';
        $secureUrl = 'https://res.cloudinary.com/testcloud/image/upload/v1/'.$publicId.'.jpg';

        $this->postJson('/api/v1/uploads/confirm', [
            'context' => 'chat_attachment',
            'conversation_uuid' => $data['conversation']->uuid,
            'public_id' => $publicId,
            'secure_url' => $secureUrl,
            'bytes' => 1000,
            'resource_type' => 'image',
            'format' => 'jpg',
        ], [
            'Idempotency-Key' => 'chat-attachment-outsider-'.uniqid('', true),
        ])->assertForbidden();
    }
}
