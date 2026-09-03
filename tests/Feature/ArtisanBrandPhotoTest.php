<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ArtisanBrandPhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        /** @var array<string, mixed> $fresh */
        $fresh = require config_path('cloudinary_uploads.php');
        config(['cloudinary_uploads' => $fresh]);
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_confirm_brand_photo_stores_url_and_shares_profile_folder(): void
    {
        config(['services.cloudinary.cloud' => 'testcloud']);

        $prefix = config('cloudinary_uploads.contexts.artisan_brand_photo.public_id_prefix');
        $profilePrefix = config('cloudinary_uploads.contexts.profile_avatar.public_id_prefix');
        $this->assertIsString($prefix);
        $this->assertSame($profilePrefix, $prefix);

        $user = User::factory()->create([
            'user_type' => UserType::Artisan,
            'avatar' => 'https://res.cloudinary.com/testcloud/image/upload/v1/live.jpg',
        ]);
        ArtisanProfile::factory()->create([
            'user_id' => $user->id,
            'profile_status' => 'approved',
        ]);

        Sanctum::actingAs($user);

        $publicId = $prefix.'/brand-upload-unit-test';
        $secureUrl = 'https://res.cloudinary.com/testcloud/image/upload/v1/'.$publicId.'.jpg';

        $response = $this->postJson('/api/v1/uploads/confirm', [
            'context' => 'artisan_brand_photo',
            'public_id' => $publicId,
            'secure_url' => $secureUrl,
            'bytes' => 1000,
            'resource_type' => 'image',
            'format' => 'jpg',
        ], [
            'Idempotency-Key' => 'brand-photo-test-'.uniqid('', true),
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.artisan_profile.brand_photo_url', $secureUrl);
        $response->assertJsonPath('data.artisan_profile.avatar_display_preference', 'live');
        $response->assertJsonPath('data.artisan_profile.display_avatar', $user->avatar);

        $profile = $user->artisanProfile?->fresh();
        $this->assertNotNull($profile);
        $this->assertSame($secureUrl, $profile->brand_photo_url);
        $this->assertSame('live', $profile->avatar_display_preference);

        $this->assertDatabaseHas('media', [
            'context' => 'artisan_brand_photo',
            'uploaded_by' => $user->id,
        ]);
        $this->assertSame(1, Media::query()->where('context', 'artisan_brand_photo')->count());
    }

    public function test_preference_brand_requires_brand_photo(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        ArtisanProfile::factory()->create([
            'user_id' => $user->id,
            'profile_status' => 'incomplete',
            'brand_photo_url' => null,
            'avatar_display_preference' => 'live',
        ]);

        Sanctum::actingAs($user);

        $this->putJson('/api/v1/artisan/profile', [
            'avatar_display_preference' => 'brand',
        ])->assertStatus(422);

        $this->assertSame('live', $user->artisanProfile?->fresh()?->avatar_display_preference);
    }

    public function test_preference_brand_and_public_display_avatar_resolution(): void
    {
        $live = 'https://res.cloudinary.com/testcloud/image/upload/v1/live-face.jpg';
        $brand = 'https://res.cloudinary.com/testcloud/image/upload/v1/brand-face.jpg';

        $user = User::factory()->create([
            'user_type' => UserType::Artisan,
            'avatar' => $live,
            'username' => 'brandpro',
        ]);
        ArtisanProfile::factory()->create([
            'user_id' => $user->id,
            'profile_status' => 'approved',
            'brand_photo_url' => $brand,
            'avatar_display_preference' => 'live',
            'is_available' => true,
        ]);

        Sanctum::actingAs($user);

        $this->putJson('/api/v1/artisan/profile', [
            'avatar_display_preference' => 'brand',
        ])->assertOk()
            ->assertJsonPath('data.artisan_profile.avatar_display_preference', 'brand')
            ->assertJsonPath('data.artisan_profile.display_avatar', $brand)
            ->assertJsonPath('data.artisan_profile.brand_photo_url', $brand);

        $viewer = User::factory()->create(['user_type' => UserType::User]);
        Sanctum::actingAs($viewer);

        $show = $this->getJson('/api/v1/artisans/brandpro');
        $show->assertOk();
        // Public user.avatar is the preferred face so list/detail cards stay consistent.
        $show->assertJsonPath('data.portfolio.user.avatar', $brand);
        $show->assertJsonPath('data.portfolio.user.live_avatar', $live);
        $show->assertJsonPath('data.portfolio.live_avatar', $live);
        $show->assertJsonPath('data.portfolio.brand_photo_url', $brand);
        $show->assertJsonPath('data.portfolio.avatar_display_preference', 'brand');
        $show->assertJsonPath('data.portfolio.display_avatar', $brand);

        $list = $this->getJson('/api/v1/artisans?per_page=50');
        $list->assertOk();
        $row = collect($list->json('data.data') ?? [])->firstWhere('user.username', 'brandpro');
        $this->assertIsArray($row);
        $this->assertSame($brand, $row['user']['avatar'] ?? null);
        $this->assertSame($live, $row['user']['live_avatar'] ?? null);
        $this->assertSame($brand, $row['display_avatar'] ?? null);
    }

    public function test_legacy_profile_defaults_to_live_display(): void
    {
        $live = 'https://res.cloudinary.com/testcloud/image/upload/v1/legacy-live.jpg';
        $user = User::factory()->create([
            'user_type' => UserType::Artisan,
            'avatar' => $live,
            'username' => 'legacyart',
        ]);
        $profile = ArtisanProfile::factory()->create([
            'user_id' => $user->id,
            'profile_status' => 'approved',
            'is_available' => true,
        ]);

        $this->assertNull($profile->brand_photo_url);
        $this->assertSame('live', $profile->resolvedAvatarDisplayPreference());
        $this->assertSame($live, $profile->displayAvatarUrl());

        $viewer = User::factory()->create(['user_type' => UserType::User]);
        Sanctum::actingAs($viewer);

        $this->getJson('/api/v1/artisans/legacyart')
            ->assertOk()
            ->assertJsonPath('data.portfolio.display_avatar', $live)
            ->assertJsonPath('data.portfolio.user.avatar', $live)
            ->assertJsonPath('data.portfolio.user.live_avatar', $live)
            ->assertJsonPath('data.portfolio.avatar_display_preference', 'live')
            ->assertJsonPath('data.portfolio.brand_photo_url', null);
    }
}
