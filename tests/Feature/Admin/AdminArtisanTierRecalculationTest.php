<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\ArtisanCertification;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Enums\UserType;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AdminArtisanTierRecalculationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function superAdmin(): Admin
    {
        return Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();
    }

    #[Test]
    public function admin_can_promote_starter_to_experience_with_verified_service_years_and_cert(): void
    {
        $artisanUser = User::factory()->create(['user_type' => UserType::Artisan]);

        $profile = ArtisanProfile::query()->create([
            'user_id' => $artisanUser->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'years_experience' => 6,
            'tier' => 'starter',
        ]);

        $category = ServiceCategory::query()->create([
            'name' => 'Electrical',
            'slug' => 'electrical-tier-'.uniqid(),
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $catalogService = Service::query()->create([
            'service_category_id' => $category->id,
            'name' => 'Wiring',
            'slug' => 'wiring-tier-'.uniqid(),
            'price' => 5000,
            'avg_hours' => 2,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $artisanService = ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $catalogService->id,
            'service_category_id' => $category->id,
            'status' => 'active',
            'years_experience' => 5,
        ]);

        ArtisanCertification::query()->create([
            'artisan_profile_id' => $profile->id,
            'artisan_service_id' => $artisanService->id,
            'title' => 'Trade certificate',
            'file_url' => 'certificates/test.pdf',
            'file_type' => 'pdf',
            'verification_status' => 'verified',
            'is_visible' => true,
        ]);

        $this->actingAs($this->superAdmin(), 'admin')
            ->patch(route('admin.artisans.tier.recalculate', $profile))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('experience', (string) $profile->fresh()->tier);
    }

    #[Test]
    public function admin_cannot_promote_from_claimed_years_without_verified_service_cert(): void
    {
        $artisanUser = User::factory()->create(['user_type' => UserType::Artisan]);

        $profile = ArtisanProfile::query()->create([
            'user_id' => $artisanUser->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'years_experience' => 6,
            'tier' => 'starter',
        ]);

        ArtisanCertification::query()->create([
            'artisan_profile_id' => $profile->id,
            'title' => 'Trade certificate',
            'file_url' => 'certificates/test.pdf',
            'file_type' => 'pdf',
            'verification_status' => 'verified',
            'is_visible' => true,
        ]);

        $this->actingAs($this->superAdmin(), 'admin')
            ->patch(route('admin.artisans.tier.recalculate', $profile))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('starter', (string) $profile->fresh()->tier);
    }

    #[Test]
    public function admin_cannot_promote_without_verified_certification(): void
    {
        $artisanUser = User::factory()->create(['user_type' => UserType::Artisan]);

        $profile = ArtisanProfile::query()->create([
            'user_id' => $artisanUser->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'years_experience' => 6,
            'total_jobs' => 25,
            'average_rating' => 4.5,
            'tier' => 'starter',
        ]);

        $this->actingAs($this->superAdmin(), 'admin')
            ->patch(route('admin.artisans.tier.recalculate', $profile))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('starter', (string) $profile->fresh()->tier);
    }

    #[Test]
    public function admin_cannot_promote_non_starter_tier(): void
    {
        $artisanUser = User::factory()->create(['user_type' => UserType::Artisan]);

        $profile = ArtisanProfile::query()->create([
            'user_id' => $artisanUser->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'years_experience' => 8,
            'tier' => 'trusted',
        ]);

        ArtisanCertification::query()->create([
            'artisan_profile_id' => $profile->id,
            'title' => 'Trade certificate',
            'file_url' => 'certificates/test.pdf',
            'file_type' => 'pdf',
            'verification_status' => 'verified',
            'is_visible' => true,
        ]);

        $this->actingAs($this->superAdmin(), 'admin')
            ->patch(route('admin.artisans.tier.recalculate', $profile))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('trusted', (string) $profile->fresh()->tier);
    }
}
