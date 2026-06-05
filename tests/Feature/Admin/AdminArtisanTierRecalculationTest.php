<?php

namespace Tests\Feature\Admin;

use App\Models\ArtisanProfile;
use App\Models\Admin;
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
    public function admin_can_trigger_artisan_tier_recalculation(): void
    {
        $artisanUser = User::factory()->create(['user_type' => UserType::Artisan]);

        // Trusted thresholds: min_jobs=25 and min_rating=4.0 (certifications=0 ok).
        $profile = ArtisanProfile::query()->create([
            'user_id' => $artisanUser->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'total_jobs' => 25,
            'average_rating' => 4.2,
            // tier defaults to 'starter' in schema; endpoint should upgrade to 'trusted'.
        ]);

        $this->actingAs($this->superAdmin(), 'admin')
            ->patch(route('admin.artisans.tier.recalculate', $profile))
            ->assertStatus(302);

        $this->assertSame('trusted', (string) $profile->fresh()->tier);
    }
}

