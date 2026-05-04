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

    private function createCatalogServiceId(): int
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

        return $svc->id;
    }

    public function test_cannot_add_more_than_five_services(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        ArtisanProfile::query()->create(['user_id' => $user->id, 'profile_status' => 'incomplete']);
        Sanctum::actingAs($user);

        $ids = [];
        for ($i = 0; $i < 5; $i++) {
            $ids[] = $this->createCatalogServiceId();
        }

        foreach ($ids as $id) {
            $this->postJson('/api/v1/artisan/services', [
                'service_id' => $id,
            ])->assertCreated();
        }

        $extra = $this->createCatalogServiceId();

        $this->postJson('/api/v1/artisan/services', [
            'service_id' => $extra,
        ])->assertStatus(422);
    }

    public function test_cannot_pause_last_active_service(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create(['user_id' => $user->id, 'profile_status' => 'incomplete']);
        Sanctum::actingAs($user);

        $sid = $this->createCatalogServiceId();

        $this->postJson('/api/v1/artisan/services', [
            'service_id' => $sid,
        ])->assertCreated();

        $serviceId = $profile->fresh()->services()->first()->id;

        $this->postJson("/api/v1/artisan/services/{$serviceId}/pause")->assertStatus(422);
    }

    public function test_creates_with_default_price_from_catalog_when_omitted(): void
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
        ])->assertCreated();

        $row = $profile->fresh()->services()->first();
        $this->assertSame('12500.50', (string) $row->price_amount);
    }

    public function test_set_preferred_by_catalog_service_id(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create(['user_id' => $user->id, 'profile_status' => 'incomplete']);
        Sanctum::actingAs($user);

        $a = $this->createCatalogServiceId();
        $b = $this->createCatalogServiceId();

        $this->postJson('/api/v1/artisan/services', ['service_id' => $a])->assertCreated();
        $this->assertSame($a, (int) $profile->fresh()->preferred_catalog_service_id);

        $this->postJson('/api/v1/artisan/services', ['service_id' => $b])->assertCreated();
        $this->assertSame($a, (int) $profile->fresh()->preferred_catalog_service_id);

        $this->postJson('/api/v1/artisan/services/preferred', [
            'service_id' => $b,
        ])->assertOk();

        $this->assertSame($b, (int) $profile->fresh()->preferred_catalog_service_id);
    }

    public function test_destroy_soft_deletes_service_row(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create(['user_id' => $user->id, 'profile_status' => 'incomplete']);
        Sanctum::actingAs($user);

        $a = $this->createCatalogServiceId();
        $b = $this->createCatalogServiceId();

        $this->postJson('/api/v1/artisan/services', ['service_id' => $a])->assertCreated();
        $this->postJson('/api/v1/artisan/services', ['service_id' => $b])->assertCreated();

        $rowB = $profile->fresh()->services()->where('service_id', $b)->first();
        $this->assertNotNull($rowB);

        $this->deleteJson("/api/v1/artisan/services/{$rowB->id}")->assertOk();

        $this->assertNull($profile->fresh()->services()->where('service_id', $b)->first());
        $this->assertNotNull(ArtisanService::withTrashed()->find($rowB->id)?->deleted_at);
    }
}
