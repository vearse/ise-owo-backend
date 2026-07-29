<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\ArtisanProfile;
use App\Models\User;
use App\Services\Artisan\ArtisanTierSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArtisanTierSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_persists_experience_tier_when_jobs_threshold_met(): void
    {
        $user = User::factory()->create();
        $profile = ArtisanProfile::query()->create([
            'user_id' => $user->id,
            'profile_status' => 'approved',
            'tier' => 'starter',
            'total_jobs' => 5,
            'average_rating' => 4.5,
            'years_experience' => 2,
        ]);

        $result = app(ArtisanTierSyncService::class)->syncTierFromGrowthRules($profile);

        $this->assertTrue($result['changed']);
        $this->assertSame('experience', $result['new_tier']);
        $this->assertSame('experience', $profile->fresh()->tier);
    }

    public function test_senior_experience_path_eligible_without_certificate(): void
    {
        $user = User::factory()->create();
        \App\Models\UserKyc::query()->create([
            'user_id' => $user->id,
            'nin_date_of_birth' => now()->subYears(30)->toDateString(),
        ]);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $user->id,
            'profile_status' => 'approved',
            'tier' => 'starter',
            'total_jobs' => 0,
            'average_rating' => null,
            'years_experience' => 6,
        ]);

        $evaluation = app(ArtisanTierSyncService::class)->evaluateStarterExperiencePromotion($profile);

        $this->assertTrue($evaluation['eligible']);
        $this->assertSame('senior_experience', $evaluation['promotion_path']);
    }

    public function test_sync_does_not_downgrade_pro_artisan_to_experience(): void
    {
        $user = User::factory()->create();
        $profile = ArtisanProfile::query()->create([
            'user_id' => $user->id,
            'profile_status' => 'approved',
            'tier' => 'pro',
            'total_jobs' => 12,
            'average_rating' => 4.2,
            'years_experience' => 6,
        ]);

        $result = app(ArtisanTierSyncService::class)->syncTierFromGrowthRules($profile);

        $this->assertFalse($result['changed']);
        $this->assertSame('pro', $result['new_tier']);
        $this->assertSame('pro', $profile->fresh()->tier);
    }
}
