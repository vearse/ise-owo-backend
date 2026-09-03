<?php

declare(strict_types=1);

namespace Tests\Feature\VideoCdn;

use App\Enums\ShowcaseVideoStatus;
use App\Enums\UserType;
use App\Enums\VideoMediaStatus;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Models\Lga;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ShowcaseVideo;
use App\Models\State;
use App\Models\User;
use App\Models\VideoMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class VideoMediaSyncTest extends TestCase
{
    use RefreshDatabase;

    private const REMOTE_ID = '31688b09-2f50-4f47-bc88-5e762a7c8379';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'video_cdn.driver' => 'bunny',
            'video_cdn.bunny.library_id' => '722912',
            'video_cdn.bunny.api_key' => 'bunny-test-key',
            'video_cdn.bunny.cdn_hostname' => 'vz-test.b-cdn.net',
        ]);
    }

    public function test_sync_processing_promotes_video_and_showcase(): void
    {
        Http::fake([
            'video.bunnycdn.com/library/722912/videos/'.self::REMOTE_ID => Http::response([
                'guid' => self::REMOTE_ID,
                'status' => 4,
                'storageSize' => 8000,
                'length' => 42,
            ], 200),
        ]);

        $country = Country::query()->create([
            'name' => 'Nigeria', 'code' => 'NG', 'phone_code' => '+234',
            'currency_code' => 'NGN', 'currency_symbol' => 'N', 'is_active' => true, 'sort_order' => 0,
        ]);
        $state = State::query()->create([
            'country_id' => $country->id, 'name' => 'Lagos', 'code' => 'LA', 'is_active' => true,
        ]);
        $lga = Lga::query()->create(['state_id' => $state->id, 'name' => 'Ikeja', 'is_active' => true]);
        $category = ServiceCategory::query()->create([
            'name' => 'Cleaning', 'slug' => 'cleaning-sync', 'is_active' => true, 'sort_order' => 1,
        ]);
        $catalogService = Service::query()->create([
            'service_category_id' => $category->id,
            'name' => 'House cleaning',
            'slug' => 'house-cleaning-sync',
            'price' => 5000,
            'avg_hours' => 2,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $artisan = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $artisan->id,
            'profile_status' => 'approved',
            'approved_at' => now(),
            'is_available' => true,
            'base_lga_id' => $lga->id,
            'base_state_id' => $state->id,
        ]);
        $service = ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $catalogService->id,
            'service_category_id' => $category->id,
            'status' => 'active',
        ]);

        $media = VideoMedia::query()->create([
            'uploaded_by' => $artisan->id,
            'context' => 'artisan_showcase_video',
            'driver' => 'bunny',
            'remote_id' => self::REMOTE_ID,
            'status' => VideoMediaStatus::Processing,
            'bytes' => 8000,
        ]);

        $showcase = ShowcaseVideo::query()->create([
            'artisan_profile_id' => $profile->id,
            'video_media_id' => $media->id,
            'artisan_service_id' => $service->id,
            'status' => ShowcaseVideoStatus::Processing,
            'visibility' => 'public',
            'published_at' => now(),
            'expires_at' => now()->addDay(),
            'originally_showcase' => true,
        ]);

        $media->forceFill([
            'subject_type' => ShowcaseVideo::class,
            'subject_id' => $showcase->id,
        ])->save();

        $this->artisan('video:sync-processing')->assertSuccessful();

        $media->refresh();
        $showcase->refresh();

        $this->assertSame(VideoMediaStatus::Ready, $media->status);
        $this->assertStringContainsString('playlist.m3u8', (string) $media->playback_url);
        $this->assertSame(ShowcaseVideoStatus::Active, $showcase->status);
        $this->assertSame(
            'https://player.mediadelivery.net/play/722912/'.self::REMOTE_ID,
            $media->metadata['embed_url'] ?? null,
        );
    }

    public function test_webhook_accepts_secret_query_param(): void
    {
        config(['video_cdn.bunny.webhook_secret' => 'webhook-test-secret']);

        $this->postJson('/api/v1/webhooks/bunny/stream?secret=webhook-test-secret', [
            'VideoGuid' => self::REMOTE_ID,
            'Status' => 4,
        ])->assertOk();
    }
}
