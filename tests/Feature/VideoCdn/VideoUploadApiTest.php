<?php

declare(strict_types=1);

namespace Tests\Feature\VideoCdn;

use App\Enums\VideoMediaStatus;
use App\Models\User;
use App\Models\VideoMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class VideoUploadApiTest extends TestCase
{
    use RefreshDatabase;

    private const REMOTE_ID = '11111111-2222-3333-4444-555555555555';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);

        config([
            'video_cdn.driver' => 'bunny',
            'video_cdn.bunny.library_id' => '999',
            'video_cdn.bunny.api_key' => 'bunny-test-key',
            'video_cdn.bunny.cdn_hostname' => 'vz-test.b-cdn.net',
            'video_cdn.bunny.tus_endpoint' => 'https://video.bunnycdn.com/tusupload',
        ]);
    }

    public function test_config_requires_auth(): void
    {
        $this->getJson('/api/v1/uploads/video/config?context=artisan_showcase_video')
            ->assertUnauthorized();
    }

    public function test_config_returns_tus_session(): void
    {
        Http::fake([
            'video.bunnycdn.com/library/999/videos' => Http::response([
                'guid' => self::REMOTE_ID,
            ], 200),
        ]);

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/uploads/video/config?context=artisan_showcase_video')
            ->assertOk()
            ->assertJsonPath('data.driver', 'bunny')
            ->assertJsonPath('data.remote_id', self::REMOTE_ID)
            ->assertJsonPath('data.upload_method', 'tus')
            ->assertJsonPath('data.max_bytes', 104857600);
    }

    public function test_confirm_creates_video_media_row(): void
    {
        Http::fake([
            'video.bunnycdn.com/library/999/videos/'.self::REMOTE_ID => Http::response([
                'guid' => self::REMOTE_ID,
                'status' => 1,
                'storageSize' => 5000,
                'length' => 45,
            ], 200),
        ]);

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/uploads/video/confirm', [
            'context' => 'artisan_showcase_video',
            'remote_id' => self::REMOTE_ID,
            'bytes' => 5000,
            'title' => 'Test clip',
        ], [
            'Idempotency-Key' => 'video-confirm-'.uniqid('', true),
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.video_media.remote_id', self::REMOTE_ID);
        $response->assertJsonPath('data.video_media.status', VideoMediaStatus::Processing->value);

        $this->assertDatabaseHas('video_media', [
            'remote_id' => self::REMOTE_ID,
            'uploaded_by' => $user->id,
            'context' => 'artisan_showcase_video',
            'driver' => 'bunny',
        ]);
    }

    public function test_destroy_removes_video_for_owner(): void
    {
        Http::fake([
            'video.bunnycdn.com/library/999/videos/'.self::REMOTE_ID => Http::response('', 200),
        ]);

        $user = User::factory()->create();
        $row = VideoMedia::query()->create([
            'uploaded_by' => $user->id,
            'context' => 'artisan_showcase_video',
            'driver' => 'bunny',
            'remote_id' => self::REMOTE_ID,
            'status' => VideoMediaStatus::Processing,
            'bytes' => 1000,
        ]);

        Sanctum::actingAs($user);

        $this->deleteJson('/api/v1/uploads/video/'.$row->uuid)
            ->assertOk();

        $this->assertDatabaseMissing('video_media', ['id' => $row->id]);
    }
}
