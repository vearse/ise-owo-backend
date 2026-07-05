<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ArtisanServiceCapTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: int, 1: array<string, mixed>} */
    private function createCatalogServiceId(): array
    {
        $cat = ServiceCategory::query()->create([
            'name' => 'Cat '.uniqid(),
            'slug' => 'cat-'.uniqid(),
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $svc = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Offer',
            'slug' => 'svc-'.uniqid(),
            'description' => null,
            'icon' => null,
            'price' => 5000,
            'sort_order' => 0,
            'is_active' => true,
            'avg_hours' => null,
        ]);

        return [$svc->id, [
            'service_id' => $svc->id,
            'packages' => [
                ['name' => 'Standard', 'price' => 5000],
            ],
        ]];
    }

    public function test_cannot_add_more_than_five_services(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        ArtisanProfile::query()->create(['user_id' => $user->id, 'profile_status' => 'approved']);
        Sanctum::actingAs($user);

        $ids = [];
        $payloads = [];
        for ($i = 0; $i < 5; $i++) {
            [$id, $body] = $this->createCatalogServiceId();
            $ids[] = $id;
            $payloads[] = $body;
        }

        foreach ($payloads as $body) {
            $this->postJson('/api/v1/artisan/services', $body)->assertCreated();
        }

        [$extraId, $extraBody] = $this->createCatalogServiceId();

        $this->postJson('/api/v1/artisan/services', $extraBody)->assertStatus(422);
    }

    public function test_unverified_cannot_add_second_service(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        ArtisanProfile::query()->create(['user_id' => $user->id, 'profile_status' => 'incomplete']);
        Sanctum::actingAs($user);

        [$a, $bodyA] = $this->createCatalogServiceId();
        [$b, $bodyB] = $this->createCatalogServiceId();

        $this->postJson('/api/v1/artisan/services', $bodyA)->assertCreated();
        $this->postJson('/api/v1/artisan/services', $bodyB)->assertStatus(422);
    }

    public function test_cannot_pause_last_active_service(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create(['user_id' => $user->id, 'profile_status' => 'incomplete']);
        Sanctum::actingAs($user);

        [, $body] = $this->createCatalogServiceId();

        $this->postJson('/api/v1/artisan/services', $body)->assertCreated();

        $serviceId = $profile->fresh()->services()->first()->id;

        $this->postJson("/api/v1/artisan/services/{$serviceId}/pause")->assertStatus(422);
    }

    public function test_creates_with_package_price_mirrored_to_row(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create(['user_id' => $user->id, 'profile_status' => 'incomplete']);
        Sanctum::actingAs($user);

        $cat = ServiceCategory::query()->create([
            'name' => 'Plumbing',
            'slug' => 'plumb-'.uniqid(),
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $svc = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Leak fix',
            'slug' => 'leak-'.uniqid(),
            'description' => null,
            'icon' => null,
            'price' => 12500.5,
            'sort_order' => 0,
            'is_active' => true,
            'avg_hours' => null,
        ]);

        $this->postJson('/api/v1/artisan/services', [
            'service_id' => $svc->id,
            'price_type' => 'hourly',
            'packages' => [
                ['name' => 'Standard', 'price' => 12500.5],
            ],
        ])->assertCreated();

        $row = $profile->fresh()->services()->first();
        $this->assertSame('12500.50', (string) $row->price_amount);
        $this->assertTrue($row->is_primary);
    }

    public function test_set_preferred_by_catalog_service_id(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create(['user_id' => $user->id, 'profile_status' => 'approved']);
        Sanctum::actingAs($user);

        [, $bodyA] = $this->createCatalogServiceId();
        [, $bodyB] = $this->createCatalogServiceId();

        $this->postJson('/api/v1/artisan/services', $bodyA)->assertCreated();
        $this->assertSame($bodyA['service_id'], (int) $profile->fresh()->preferred_catalog_service_id);

        $this->postJson('/api/v1/artisan/services', $bodyB)->assertCreated();
        $this->assertSame($bodyA['service_id'], (int) $profile->fresh()->preferred_catalog_service_id);

        $this->postJson('/api/v1/artisan/services/preferred', [
            'service_id' => $bodyB['service_id'],
        ])->assertOk();

        $this->assertSame($bodyB['service_id'], (int) $profile->fresh()->preferred_catalog_service_id);
    }

    public function test_destroy_soft_deletes_service_row(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create(['user_id' => $user->id, 'profile_status' => 'approved']);
        Sanctum::actingAs($user);

        [, $bodyA] = $this->createCatalogServiceId();
        [, $bodyB] = $this->createCatalogServiceId();

        $this->postJson('/api/v1/artisan/services', $bodyA)->assertCreated();
        $this->postJson('/api/v1/artisan/services', $bodyB)->assertCreated();

        $rowB = $profile->fresh()->services()->where('service_id', $bodyB['service_id'])->first();
        $this->assertNotNull($rowB);

        $this->deleteJson("/api/v1/artisan/services/{$rowB->id}")->assertOk();

        $this->assertNull($profile->fresh()->services()->where('service_id', $bodyB['service_id'])->first());
        $this->assertNotNull(ArtisanService::withTrashed()->find($rowB->id)?->deleted_at);
    }

    public function test_vocational_expectations_returns_ok(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        ArtisanProfile::query()->create(['user_id' => $user->id, 'profile_status' => 'incomplete']);
        Sanctum::actingAs($user);

        [, $body] = $this->createCatalogServiceId();
        $this->postJson('/api/v1/artisan/services', $body)->assertCreated();

        $res = $this->getJson('/api/v1/artisan/services/vocational-expectations')->assertOk();
        $data = $res->json('data');
        $this->assertIsArray($data);
        $this->assertNotEmpty($data);
        $this->assertArrayHasKey('expectation_packages', $data[0]);
    }

    public function test_adding_service_syncs_years_experience_to_profile(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $user->id,
            'profile_status' => 'incomplete',
            'years_experience' => 0,
        ]);
        Sanctum::actingAs($user);

        [, $body] = $this->createCatalogServiceId();
        $body['years_experience'] = 6;

        $this->postJson('/api/v1/artisan/services', $body)->assertCreated();

        $this->assertSame(6, (int) $profile->fresh()->years_experience);
    }
}
