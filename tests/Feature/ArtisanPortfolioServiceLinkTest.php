<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\Artisan\ArtisanPortfolioAssetService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ArtisanPortfolioServiceLinkTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: ServiceCategory, 1: Service, 2: Service}
     */
    private function seedCatalog(): array
    {
        $category = ServiceCategory::query()->create([
            'name' => 'Plumbing',
            'slug' => 'plumbing-portfolio-test',
            'group' => 'Skilled Trades',
            'description' => null,
            'icon' => null,
            'color' => null,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $serviceA = Service::query()->create([
            'service_category_id' => $category->id,
            'name' => 'Toilet repair',
            'slug' => 'toilet-repair-portfolio-test',
            'description' => null,
            'icon' => null,
            'price' => 100,
            'sort_order' => 1,
        ]);

        $serviceB = Service::query()->create([
            'service_category_id' => $category->id,
            'name' => 'Kitchen clog',
            'slug' => 'kitchen-clog-portfolio-test',
            'description' => null,
            'icon' => null,
            'price' => 200,
            'sort_order' => 2,
        ]);

        return [$category, $serviceA, $serviceB];
    }

    public function test_add_photo_links_artisan_service_and_denormalizes_category(): void
    {
        [$category, $catalogService] = $this->seedCatalog();
        $user = User::factory()->create();
        $profile = ArtisanProfile::factory()->create(['user_id' => $user->id]);
        $as = ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $catalogService->id,
            'service_category_id' => $category->id,
            'price_type' => 'hourly',
            'price_amount' => 6500,
            'years_experience' => 3,
            'description' => null,
            'status' => 'active',
        ]);

        $assets = app(ArtisanPortfolioAssetService::class);
        $photo = $assets->addPhoto($profile, 'https://res.cloudinary.com/demo/image/upload/sample.jpg', $as->id, 'Before/after');

        $this->assertSame($as->id, $photo->artisan_service_id);
        $this->assertSame($category->id, $photo->service_category_id);
    }

    public function test_add_photo_rejects_service_from_other_profile(): void
    {
        [$category, $catalogService] = $this->seedCatalog();
        $profileA = ArtisanProfile::factory()->create();
        $profileB = ArtisanProfile::factory()->create();
        $theirService = ArtisanService::query()->create([
            'artisan_profile_id' => $profileB->id,
            'service_id' => $catalogService->id,
            'service_category_id' => $category->id,
            'price_type' => 'hourly',
            'price_amount' => 1000,
            'years_experience' => 1,
            'description' => null,
            'status' => 'active',
        ]);

        $assets = app(ArtisanPortfolioAssetService::class);
        $this->expectException(ModelNotFoundException::class);
        $assets->addPhoto($profileA, 'https://example.com/z.jpg', $theirService->id, null);
    }

    public function test_max_photos_per_artisan_service_is_enforced(): void
    {
        [$category, $serviceA, $serviceB] = $this->seedCatalog();
        $profile = ArtisanProfile::factory()->create();
        $as = ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $serviceA->id,
            'service_category_id' => $category->id,
            'price_type' => 'hourly',
            'price_amount' => 1000,
            'years_experience' => 1,
            'description' => null,
            'status' => 'active',
        ]);

        $assets = app(ArtisanPortfolioAssetService::class);
        for ($i = 0; $i < ArtisanPortfolioAssetService::MAX_PHOTOS_PER_SERVICE; $i++) {
            $assets->addPhoto($profile, "https://example.com/p{$i}.jpg", $as->id, null);
        }

        $this->expectException(ValidationException::class);
        $assets->addPhoto($profile, 'https://example.com/overflow.jpg', $as->id, null);
    }

    public function test_second_service_same_category_allows_separate_photo_budget(): void
    {
        [$category, $serviceA, $serviceB] = $this->seedCatalog();
        $profile = ArtisanProfile::factory()->create();
        $asA = ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $serviceA->id,
            'service_category_id' => $category->id,
            'price_type' => 'hourly',
            'price_amount' => 1000,
            'years_experience' => 1,
            'description' => null,
            'status' => 'active',
        ]);
        $asB = ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $serviceB->id,
            'service_category_id' => $category->id,
            'price_type' => 'hourly',
            'price_amount' => 2000,
            'years_experience' => 2,
            'description' => null,
            'status' => 'active',
        ]);

        $assets = app(ArtisanPortfolioAssetService::class);
        $assets->addPhoto($profile, 'https://example.com/a1.jpg', $asA->id, null);
        $photo = $assets->addPhoto($profile, 'https://example.com/b1.jpg', $asB->id, null);

        $this->assertSame($asB->id, $photo->artisan_service_id);
    }
}
