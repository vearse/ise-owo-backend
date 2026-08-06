<?php

declare(strict_types=1);

namespace Tests\Feature\VideoCdn;

use App\Enums\VideoMediaStatus;
use App\Jobs\VideoCdn\ProcessBunnyStreamWebhookJob;
use App\Models\User;
use App\Models\VideoMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class BunnyStreamWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const REMOTE_ID = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'video_cdn.driver' => 'bunny',
            'video_cdn.bunny.cdn_hostname' => 'vz-test.b-cdn.net',
            'video_cdn.bunny.webhook_secret' => 'webhook-test-secret',
        ]);
    }

    public function test_webhook_rejects_invalid_secret(): void
    {
        $this->postJson('/api/v1/webhooks/bunny/stream', [
            'VideoGuid' => self::REMOTE_ID,
            'Status' => 4,
        ])->assertUnauthorized();
    }

    public function test_webhook_dispatches_job(): void
    {
        Queue::fake();

        $this->postJson('/api/v1/webhooks/bunny/stream', [
            'VideoGuid' => self::REMOTE_ID,
            'Status' => 4,
            'Length' => 58,
        ], [
            'X-IseOwo-Bunny-Webhook-Secret' => 'webhook-test-secret',
        ])->assertOk();

        Queue::assertPushed(ProcessBunnyStreamWebhookJob::class);
    }

    public function test_webhook_marks_video_ready(): void
    {
        $user = User::factory()->create();
        VideoMedia::query()->create([
            'uploaded_by' => $user->id,
            'context' => 'artisan_showcase_video',
            'driver' => 'bunny',
            'remote_id' => self::REMOTE_ID,
            'status' => VideoMediaStatus::Processing,
            'bytes' => 8000,
        ]);

        ProcessBunnyStreamWebhookJob::dispatch([
            'VideoGuid' => self::REMOTE_ID,
            'Status' => 4,
            'Length' => 58,
        ]);

        $this->assertDatabaseHas('video_media', [
            'remote_id' => self::REMOTE_ID,
            'status' => VideoMediaStatus::Ready->value,
            'duration_seconds' => 58,
        ]);
    }
}
