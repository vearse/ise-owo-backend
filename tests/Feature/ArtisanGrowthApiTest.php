<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ArtisanGrowthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_artisan_can_fetch_growth_payload(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        ArtisanProfile::factory()->create([
            'user_id' => $user->id,
            'total_jobs' => 10,
            'average_rating' => 4.1,
        ]);
        Sanctum::actingAs($user);

        $res = $this->getJson('/api/v1/artisan/growth');

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'schema_version',
                    'tiers',
                    'metrics' => ['jobs_completed', 'rating', 'certifications_count', 'verified_certifications_count', 'years_experience'],
                    'progress' => [
                        'current_tier',
                        'next_tier',
                        'is_at_max_tier',
                        'toward_next_tier_percent',
                        'roadmap',
                        'unmet_requirements',
                    ],
                ],
            ]);
        $this->assertCount(5, $res->json('data.tiers'));
        $this->assertSame(10, $res->json('data.metrics.jobs_completed'));
    }

    public function test_customer_receives_403(): void
    {
        $user = User::factory()->create(['user_type' => UserType::User]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/artisan/growth')->assertForbidden();
    }
}
