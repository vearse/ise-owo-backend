<?php

declare(strict_types=1);

namespace Tests\Feature\Showcase;

use App\Enums\ShowcaseVideoStatus;
use App\Enums\UserType;
use App\Enums\VideoMediaStatus;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\Lga;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ShowcaseVideo;
use App\Models\State;
use App\Models\User;
use App\Models\VideoMedia;
use App\Services\Showcase\ShowcaseAttributionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ShowcasePhaseBTest extends TestCase
{
    use RefreshDatabase;

    private const REMOTE_ID = 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    /**
     * @return array{artisan: User, profile: ArtisanProfile, service: ArtisanService, customer: User, catalogService: Service, category: ServiceCategory}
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
        $category = ServiceCategory::query()->create([
            'name' => 'Textiles', 'slug' => 'textiles-showcase-b', 'is_active' => true, 'sort_order' => 1,
        ]);
        $catalogService = Service::query()->create([
            'service_category_id' => $category->id,
            'name' => 'Custom Textiles Weaving',
            'slug' => 'custom-textiles-weaving-b',
            'price' => 5000,
            'avg_hours' => 2,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $artisan = User::factory()->create([
            'user_type' => UserType::Artisan,
            'username' => 'weaver-showcase-b',
        ]);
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

        $customer = User::factory()->create(['user_type' => UserType::User]);

        return [
            'artisan' => $artisan,
            'profile' => $profile,
            'service' => $service,
            'customer' => $customer,
            'catalogService' => $catalogService,
            'category' => $category,
        ];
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

    /**
     * @param  array{artisan: User, profile: ArtisanProfile, service: ArtisanService}  $world
     */
    private function seedActiveShowcase(array $world, ?string $caption = 'Live weave'): ShowcaseVideo
    {
        $video = $this->makeReadyVideo($world['artisan']);

        return ShowcaseVideo::query()->create([
            'artisan_profile_id' => $world['profile']->id,
            'video_media_id' => $video->id,
            'artisan_service_id' => $world['service']->id,
            'status' => ShowcaseVideoStatus::Active,
            'visibility' => 'public',
            'caption' => $caption,
            'location_label' => 'Ikeja',
            'published_at' => now(),
            'expires_at' => now()->addDay(),
            'originally_showcase' => true,
        ]);
    }

    public function test_public_feed_returns_active_ready_clips(): void
    {
        $world = $this->seedArtisanWorld();
        $showcase = $this->seedActiveShowcase($world);

        $response = $this->getJson('/api/v1/public/showcase/feed');

        $response->assertOk()
            ->assertJsonPath('data.data.0.clips.0.uuid', $showcase->uuid)
            ->assertJsonPath('data.data.0.artisan.username', 'weaver-showcase-b');
    }

    public function test_explore_returns_active_clips_with_pagination(): void
    {
        $world = $this->seedArtisanWorld();
        $this->seedActiveShowcase($world, 'Explore clip');

        $this->getJson('/api/v1/public/showcase/explore?sort=newest')
            ->assertOk()
            ->assertJsonPath('data.data.0.caption', 'Explore clip')
            ->assertJsonStructure([
                'data' => [
                    'data',
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ]);
    }

    public function test_artisan_clips_by_username(): void
    {
        $world = $this->seedArtisanWorld();
        $showcase = $this->seedActiveShowcase($world);

        Sanctum::actingAs($world['customer']);

        $this->getJson('/api/v1/showcase/artisans/weaver-showcase-b')
            ->assertOk()
            ->assertJsonPath('data.clips.0.uuid', $showcase->uuid)
            ->assertJsonPath('data.artisan.username', 'weaver-showcase-b');
    }

    public function test_record_view_increments_counters(): void
    {
        $world = $this->seedArtisanWorld();
        $showcase = $this->seedActiveShowcase($world);

        Sanctum::actingAs($world['customer']);

        $this->postJson("/api/v1/showcase/{$showcase->uuid}/view", [
            'watch_ms' => 4000,
            'completed' => false,
        ])->assertOk()
            ->assertJsonPath('data.recorded_unique', true);

        $showcase->refresh();
        $this->assertSame(1, $showcase->views_count);
        $this->assertSame(1, $showcase->unique_viewers_count);

        $this->postJson("/api/v1/showcase/{$showcase->uuid}/view", [
            'watch_ms' => 9000,
            'completed' => true,
        ])->assertOk()
            ->assertJsonPath('data.recorded_unique', false);

        $showcase->refresh();
        $this->assertSame(2, $showcase->views_count);
        $this->assertSame(1, $showcase->unique_viewers_count);
        $this->assertSame(1, $showcase->completions_count);
    }

    public function test_reaction_toggle_updates_counters(): void
    {
        $world = $this->seedArtisanWorld();
        $showcase = $this->seedActiveShowcase($world);

        Sanctum::actingAs($world['customer']);

        $this->postJson("/api/v1/showcase/{$showcase->uuid}/reactions", ['type' => 'like'])
            ->assertOk()
            ->assertJsonPath('data.reacted', true)
            ->assertJsonPath('data.likes_count', 1);

        $this->postJson("/api/v1/showcase/{$showcase->uuid}/reactions", ['type' => 'like'])
            ->assertOk()
            ->assertJsonPath('data.reacted', false)
            ->assertJsonPath('data.likes_count', 0);

        $this->postJson("/api/v1/showcase/{$showcase->uuid}/reactions", ['type' => 'fire'])
            ->assertOk()
            ->assertJsonPath('data.reacted', true)
            ->assertJsonPath('data.fires_count', 1);
    }

    public function test_favourites_feed_returns_favourited_artisans_with_active_clips(): void
    {
        $world = $this->seedArtisanWorld();
        $showcase = $this->seedActiveShowcase($world);

        \App\Models\ArtisanFavourite::query()->create([
            'user_id' => $world['customer']->id,
            'artisan_profile_id' => $world['profile']->id,
        ]);

        Sanctum::actingAs($world['customer']);

        $this->getJson('/api/v1/showcase/favourites')
            ->assertOk()
            ->assertJsonPath('data.data.0.clips.0.uuid', $showcase->uuid)
            ->assertJsonPath('data.data.0.artisan.favourited', true);
    }

    public function test_favourites_feed_empty_when_none_favourited(): void
    {
        $world = $this->seedArtisanWorld();
        $this->seedActiveShowcase($world);

        Sanctum::actingAs($world['customer']);

        $this->getJson('/api/v1/showcase/favourites')
            ->assertOk()
            ->assertJsonPath('data.data', [])
            ->assertJsonPath('data.has_more', false);
    }

    public function test_favourite_creates_row_and_inbox_notification(): void
    {
        $world = $this->seedArtisanWorld();

        Sanctum::actingAs($world['customer']);

        $this->postJson('/api/v1/artisans/'.$world['profile']->id.'/favourite')
            ->assertOk()
            ->assertJsonPath('data.favourited', true);

        $this->assertDatabaseHas('artisan_favourites', [
            'user_id' => $world['customer']->id,
            'artisan_profile_id' => $world['profile']->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $world['artisan']->id,
            'type' => \App\Notifications\Showcase\ShowcaseFavouritedNotification::class,
        ]);
    }

    public function test_artisan_cannot_favourite_themselves(): void
    {
        $world = $this->seedArtisanWorld();

        Sanctum::actingAs($world['artisan']);

        $this->postJson('/api/v1/artisans/'.$world['profile']->id.'/favourite')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['artisan']);

        $this->assertDatabaseMissing('artisan_favourites', [
            'user_id' => $world['artisan']->id,
            'artisan_profile_id' => $world['profile']->id,
        ]);
    }

    public function test_owner_can_record_view_on_processing_showcase(): void
    {
        $world = $this->seedArtisanWorld();
        $showcase = $this->seedActiveShowcase($world);
        $showcase->status = ShowcaseVideoStatus::Processing;
        $showcase->save();

        Sanctum::actingAs($world['artisan']);

        $this->postJson("/api/v1/showcase/{$showcase->uuid}/view", [
            'watch_ms' => 2000,
            'completed' => false,
        ])->assertOk()
            ->assertJsonPath('data.recorded_unique', true);
    }

    public function test_job_attribution_increments_bookings_started_count(): void
    {
        $world = $this->seedArtisanWorld();
        $showcase = $this->seedActiveShowcase($world);

        $job = Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $world['customer']->id,
            'service_category_id' => $world['category']->id,
            'service_id' => $world['catalogService']->id,
            'title' => 'Showcase booking',
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Dispatching,
            'attribution_showcase_video_id' => $showcase->id,
        ]);

        app(ShowcaseAttributionService::class)->onJobPublished($job->fresh());

        $showcase->refresh();
        $this->assertSame(1, $showcase->bookings_started_count);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $world['artisan']->id,
            'type' => \App\Notifications\Showcase\ShowcaseBookingStartedNotification::class,
        ]);
    }

    public function test_guest_profile_includes_showcase_sections(): void
    {
        $world = $this->seedArtisanWorld();
        $this->seedActiveShowcase($world);

        $portfolio = ShowcaseVideo::query()->create([
            'artisan_profile_id' => $world['profile']->id,
            'video_media_id' => $this->makeReadyVideo($world['artisan'], 'cccccccc-cccc-cccc-cccc-cccccccccccc')->id,
            'artisan_service_id' => $world['service']->id,
            'status' => ShowcaseVideoStatus::Portfolio,
            'visibility' => 'public',
            'published_at' => now()->subDays(2),
            'expires_at' => now()->subDay(),
            'archived_at' => now()->subDay(),
            'originally_showcase' => true,
            'views_count' => 12,
        ]);

        $this->getJson('/api/v1/public/artisans/weaver-showcase-b')
            ->assertOk()
            ->assertJsonPath('data.portfolio.active_showcase_clips.0.uuid', fn ($uuid) => is_string($uuid))
            ->assertJsonPath('data.portfolio.portfolio_videos.0.uuid', $portfolio->uuid)
            ->assertJsonPath('data.portfolio.portfolio_videos.0.views_count', 12);
    }
}
