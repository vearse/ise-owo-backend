<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\ArtisanCertification;
use App\Models\ArtisanProfile;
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
    public function admin_can_promote_starter_to_experience_with_years_and_verified_cert(): void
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
            ->assertSessionHas('success');

        $this->assertSame('experience', (string) $profile->fresh()->tier);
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
