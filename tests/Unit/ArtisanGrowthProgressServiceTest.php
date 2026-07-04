<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\UserType;
use App\Models\ArtisanCertification;
use App\Models\ArtisanProfile;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\Artisan\ArtisanGrowthConfigRepository;
use App\Services\Artisan\ArtisanGrowthProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ArtisanGrowthProgressServiceTest extends TestCase
{
    use RefreshDatabase;

    private ArtisanGrowthProgressService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ArtisanGrowthProgressService(new ArtisanGrowthConfigRepository);
    }

    public function test_new_artisan_is_starter_with_next_trusted_and_unmet(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::factory()->create([
            'user_id' => $user->id,
            'total_jobs' => 0,
            'average_rating' => 0,
        ]);

        $payload = $this->service->buildPayload($profile->fresh());

        $this->assertSame(1, $payload['schema_version']);
        $this->assertSame('Starter', $payload['progress']['current_tier']);
        $this->assertSame('Experience', $payload['progress']['next_tier']);
        $this->assertFalse($payload['progress']['is_at_max_tier']);
        $this->assertGreaterThan(0, count($payload['progress']['unmet_requirements']));
        $types = array_column($payload['progress']['unmet_requirements'], 'type');
        $this->assertContains('experience_tier', $types);
    }

    public function test_meets_trusted_threshold(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::factory()->create([
            'user_id' => $user->id,
            'total_jobs' => 25,
            'average_rating' => 4.3,
        ]);

        $payload = $this->service->buildPayload($profile->fresh());

        $this->assertSame('Trusted', $payload['progress']['current_tier']);
        $this->assertSame('Pro', $payload['progress']['next_tier']);
        $this->assertNotEmpty($payload['progress']['unmet_requirements']);
    }

    public function test_elite_at_max_tier(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::factory()->create([
            'user_id' => $user->id,
            'total_jobs' => 500,
            'average_rating' => 4.9,
        ]);
        $cat = ServiceCategory::query()->create([
            'name' => 'Test Cat',
            'slug' => 'test-cat-'.uniqid(),
            'sort_order' => 1,
        ]);
        ArtisanCertification::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_category_id' => $cat->id,
            'title' => 'A',
            'issuing_body' => 'B',
            'issued_date' => now()->subYear(),
            'file_url' => 'https://example.com/a.pdf',
            'file_type' => 'pdf',
            'verification_status' => 'verified',
            'is_visible' => true,
        ]);
        ArtisanCertification::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_category_id' => $cat->id,
            'title' => 'B',
            'issuing_body' => 'C',
            'issued_date' => now()->subYear(),
            'file_url' => 'https://example.com/b.pdf',
            'file_type' => 'pdf',
            'verification_status' => 'verified',
            'is_visible' => true,
        ]);

        $payload = $this->service->buildPayload($profile->fresh());

        $this->assertSame('Elite', $payload['progress']['current_tier']);
        $this->assertNull($payload['progress']['next_tier']);
        $this->assertTrue($payload['progress']['is_at_max_tier']);
        $this->assertSame(100, $payload['progress']['toward_next_tier_percent']);
        $this->assertSame('current', collect($payload['progress']['roadmap'])->last()['state']);
    }

    public function test_five_jobs_reaches_experience_without_certificate(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::factory()->create([
            'user_id' => $user->id,
            'total_jobs' => 5,
            'average_rating' => 4.0,
            'years_experience' => 1,
        ]);

        $payload = $this->service->buildPayload($profile->fresh());

        $this->assertSame('Experience', $payload['progress']['current_tier']);
        $this->assertSame('Trusted', $payload['progress']['next_tier']);
    }

    public function test_veteran_with_verified_certificate_reaches_experience(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::factory()->create([
            'user_id' => $user->id,
            'total_jobs' => 1,
            'average_rating' => 4.0,
            'years_experience' => 6,
        ]);
        $cat = ServiceCategory::query()->create([
            'name' => 'Vet Cat',
            'slug' => 'vet-cat-'.uniqid(),
            'sort_order' => 1,
        ]);
        ArtisanCertification::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_category_id' => $cat->id,
            'title' => 'Trade cert',
            'issuing_body' => 'Board',
            'issued_date' => now()->subYears(2),
            'file_url' => 'https://example.com/a.pdf',
            'file_type' => 'pdf',
            'verification_status' => 'verified',
            'is_visible' => true,
        ]);

        $payload = $this->service->buildPayload($profile->fresh());

        $this->assertSame('Experience', $payload['progress']['current_tier']);
    }

    public function test_roadmap_states_for_starter(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::factory()->create([
            'user_id' => $user->id,
            'total_jobs' => 3,
            'average_rating' => 4.0,
        ]);

        $payload = $this->service->buildPayload($profile->fresh());
        $roadmap = $payload['progress']['roadmap'];
        $this->assertSame('current', $roadmap[0]['state']);
        $this->assertSame('locked', $roadmap[1]['state']);
    }
}
