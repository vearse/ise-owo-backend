<?php

declare(strict_types=1);

namespace Tests\Feature\Showcase;

use App\Enums\ShowcaseVideoStatus;
use App\Enums\UserType;
use App\Enums\VideoMediaStatus;
use App\Models\AppSetting;
use App\Models\ArtisanFavourite;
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
use App\Services\Showcase\ShowcaseExpireService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ShowcasePhaseATest extends TestCase
{
    use RefreshDatabase;

    private const REMOTE_ID = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';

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

    /**
     * @return array{artisan: User, profile: ArtisanProfile, service: ArtisanService, customer: User}
     */
    private function seedArtisanWorld(): array
    {
        $country = Country::query()->create([
            'name' => 'Nigeria', 'code' => 'NG', 'phone_code' => '+234',
            'currency_code' => 'NGN', 'currency_symbol' => 'N', 'is_active' => true, 'sort_order' => 0,
        ]);
        $state = State::query()->create([
            'country_id' => $country->id, 'name' => 'Lagos', 'code' => 'LA', 'is_active' => true,
        ]);
        $lga = Lga::query()->create(['state_id' => $state->id, 'name' => 'Ikeja', 'is_active' => true]);
        $cat = ServiceCategory::query()->create([
            'name' => 'Textiles', 'slug' => 'textiles-showcase', 'is_active' => true, 'sort_order' => 1,
        ]);
        $catalogService = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Custom Textiles Weaving',
            'slug' => 'custom-textiles-weaving',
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
            'service_category_id' => $cat->id,
            'status' => 'active',
        ]);

        $customer = User::factory()->create(['user_type' => UserType::User]);

        return compact('artisan', 'profile', 'service', 'customer');
    }

    private function makeReadyVideo(User $owner, string $remoteId = self::REMOTE_ID): VideoMedia
    {
        return VideoMedia::query()->create([
            'uploaded_by' => $owner->id,
            'context' => 'artisan_showcase_video',
            'driver' => 'bunny',
            'remote_id' => $remoteId,
            'status' => VideoMediaStatus::Ready,
            'bytes' => 24500000,
            'duration_seconds' => 45,
            'playback_url' => 'https://vz-test.b-cdn.net/'.$remoteId.'/playlist.m3u8',
            'thumbnail_url' => 'https://vz-test.b-cdn.net/'.$remoteId.'/thumbnail.jpg',
        ]);
    }

    public function test_publish_creates_active_showcase_when_video_ready(): void
    {
        $world = $this->seedArtisanWorld();
        $video = $this->makeReadyVideo($world['artisan']);

        Sanctum::actingAs($world['artisan']);

        $response = $this->postJson('/api/v1/artisan/showcase', [
            'video_media_uuid' => $video->uuid,
            'artisan_service_id' => $world['service']->id,
            'caption' => 'Weaving process',
            'location_label' => 'Ikeja',
            'is_before_after' => false,
            'client_duration_seconds' => 45,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.showcase.status', ShowcaseVideoStatus::Active->value)
            ->assertJsonPath('data.showcase.caption', 'Weaving process');

        $this->assertDatabaseHas('showcase_videos', [
            'video_media_id' => $video->id,
            'artisan_profile_id' => $world['profile']->id,
            'status' => ShowcaseVideoStatus::Active->value,
        ]);

        $video->refresh();
        $this->assertSame(ShowcaseVideo::class, $video->subject_type);
        $this->assertNotNull($video->subject_id);
    }

    public function test_publish_rejects_when_max_active_reached(): void
    {
        AppSetting::putInt(AppSetting::KEY_SHOWCASE_MAX_ACTIVE, 1);
        $world = $this->seedArtisanWorld();
        $video1 = $this->makeReadyVideo($world['artisan'], '11111111-1111-1111-1111-111111111111');
        $video2 = $this->makeReadyVideo($world['artisan'], '22222222-2222-2222-2222-222222222222');

        ShowcaseVideo::query()->create([
            'artisan_profile_id' => $world['profile']->id,
            'video_media_id' => $video1->id,
            'artisan_service_id' => $world['service']->id,
            'status' => ShowcaseVideoStatus::Active,
            'visibility' => 'public',
            'published_at' => now(),
            'expires_at' => now()->addHours(24),
            'originally_showcase' => true,
        ]);

        Sanctum::actingAs($world['artisan']);

        $this->postJson('/api/v1/artisan/showcase', [
            'video_media_uuid' => $video2->uuid,
            'artisan_service_id' => $world['service']->id,
            'caption' => 'Second',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['showcase']);
    }

    public function test_expire_moves_active_to_portfolio(): void
    {
        $world = $this->seedArtisanWorld();
        $video = $this->makeReadyVideo($world['artisan']);

        $row = ShowcaseVideo::query()->create([
            'artisan_profile_id' => $world['profile']->id,
            'video_media_id' => $video->id,
            'artisan_service_id' => $world['service']->id,
            'status' => ShowcaseVideoStatus::Active,
            'visibility' => 'public',
            'published_at' => now()->subHours(25),
            'expires_at' => now()->subMinute(),
            'originally_showcase' => true,
        ]);

        $count = app(ShowcaseExpireService::class)->expireDue();
        $this->assertSame(1, $count);

        $row->refresh();
        $this->assertSame(ShowcaseVideoStatus::Portfolio, $row->status);
        $this->assertNotNull($row->archived_at);
    }

    public function test_status_endpoint_reports_can_publish(): void
    {
        $world = $this->seedArtisanWorld();
        Sanctum::actingAs($world['artisan']);

        $this->getJson('/api/v1/artisan/showcase/status')
            ->assertOk()
            ->assertJsonPath('data.active_count', 0)
            ->assertJsonPath('data.max_active', 1)
            ->assertJsonPath('data.lifetime_hours', 72)
            ->assertJsonPath('data.can_publish', true)
            ->assertJsonPath('data.has_active', false);
    }

    public function test_destroy_requires_ownership(): void
    {
        $world = $this->seedArtisanWorld();
        $video = $this->makeReadyVideo($world['artisan']);
        $row = ShowcaseVideo::query()->create([
            'artisan_profile_id' => $world['profile']->id,
            'video_media_id' => $video->id,
            'artisan_service_id' => $world['service']->id,
            'status' => ShowcaseVideoStatus::Portfolio,
            'visibility' => 'public',
            'published_at' => now()->subDays(2),
            'expires_at' => now()->subDay(),
            'archived_at' => now()->subDay(),
            'originally_showcase' => true,
        ]);

        $other = User::factory()->create(['user_type' => UserType::Artisan]);
        ArtisanProfile::query()->create([
            'user_id' => $other->id,
            'profile_status' => 'approved',
            'approved_at' => now(),
            'is_available' => true,
        ]);

        Http::fake([
            'video.bunnycdn.com/library/999/videos/'.self::REMOTE_ID => Http::response('', 200),
        ]);

        Sanctum::actingAs($other);
        $this->deleteJson('/api/v1/artisan/showcase/'.$row->uuid)->assertForbidden();

        Sanctum::actingAs($world['artisan']);
        $this->deleteJson('/api/v1/artisan/showcase/'.$row->uuid)->assertOk();

        $this->assertSoftDeleted('showcase_videos', ['id' => $row->id]);
    }

    public function test_favourite_toggle(): void
    {
        $world = $this->seedArtisanWorld();
        $profileId = $world['profile']->id;

        Sanctum::actingAs($world['customer']);

        $this->getJson("/api/v1/artisans/{$profileId}/favourite")
            ->assertOk()
            ->assertJsonPath('data.favourited', false);

        $this->postJson("/api/v1/artisans/{$profileId}/favourite")
            ->assertOk()
            ->assertJsonPath('data.favourited', true);

        $this->assertDatabaseHas('artisan_favourites', [
            'user_id' => $world['customer']->id,
            'artisan_profile_id' => $profileId,
        ]);

        $this->deleteJson("/api/v1/artisans/{$profileId}/favourite")
            ->assertOk()
            ->assertJsonPath('data.favourited', false);

        $this->assertSame(0, ArtisanFavourite::query()->count());
    }

    public function test_cannot_favourite_self(): void
    {
        $world = $this->seedArtisanWorld();
        Sanctum::actingAs($world['artisan']);

        $this->postJson('/api/v1/artisans/'.$world['profile']->id.'/favourite')
            ->assertStatus(422);
    }

    public function test_publish_rejects_foreign_video_media(): void
    {
        $world = $this->seedArtisanWorld();
        $other = User::factory()->create(['user_type' => UserType::User]);
        $video = $this->makeReadyVideo($other);

        Sanctum::actingAs($world['artisan']);

        $this->postJson('/api/v1/artisan/showcase', [
            'video_media_uuid' => $video->uuid,
            'artisan_service_id' => $world['service']->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['video_media_uuid']);
    }

    public function test_idempotent_republish_same_video_media(): void
    {
        $world = $this->seedArtisanWorld();
        $video = $this->makeReadyVideo($world['artisan']);

        Sanctum::actingAs($world['artisan']);

        $first = $this->postJson('/api/v1/artisan/showcase', [
            'video_media_uuid' => $video->uuid,
            'artisan_service_id' => $world['service']->id,
            'caption' => 'First',
        ])->assertCreated();

        $uuid = $first->json('data.showcase.uuid');

        $second = $this->postJson('/api/v1/artisan/showcase', [
            'video_media_uuid' => $video->uuid,
            'artisan_service_id' => $world['service']->id,
            'caption' => 'Second attempt',
        ])->assertCreated();

        $this->assertSame($uuid, $second->json('data.showcase.uuid'));
        $this->assertSame(1, ShowcaseVideo::query()->count());
    }
}
