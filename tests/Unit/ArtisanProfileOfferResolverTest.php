<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\ArtisanServicePackage;
use App\Models\Country;
use App\Models\Job;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServicePackage;
use App\Models\User;
use App\Services\Artisan\ArtisanProfileOfferResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArtisanProfileOfferResolverTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolves_package_price_without_preferred_catalog_service(): void
    {
        $customer = User::factory()->create(['user_type' => UserType::User]);

        $country = Country::query()->create([
            'name' => 'Nigeria', 'code' => 'NG', 'phone_code' => '+234',
            'currency_code' => 'NGN', 'currency_symbol' => 'N', 'is_active' => true, 'sort_order' => 0,
        ]);

        $cat = ServiceCategory::query()->create([
            'name' => 'Plumbing',
            'slug' => 'plumbing-resolver',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Toilet repair',
            'slug' => 'toilet-repair-resolver',
            'price' => 6250,
            'avg_hours' => 2,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $catalogPackage = ServicePackage::query()->create([
            'service_id' => $service->id,
            'name' => 'Standard',
            'price' => 12500,
            'estimated_hours' => 2,
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $profile = ArtisanProfile::factory()->create([
            'preferred_catalog_service_id' => null,
        ]);

        $artisanService = ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'status' => 'active',
        ]);

        ArtisanServicePackage::query()->create([
            'artisan_service_id' => $artisanService->id,
            'name' => 'Standard',
            'price' => 18000,
            'estimated_hours' => 2,
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $job = Job::query()->create([
            'customer_id' => $customer->id,
            'service_category_id' => $cat->id,
            'service_id' => $service->id,
            'service_package_id' => $catalogPackage->id,
            'country_id' => $country->id,
            'title' => 'Fix toilet',
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Dispatching,
        ]);

        $profile->load(['services.packages']);

        $resolved = app(ArtisanProfileOfferResolver::class)->resolveForJob($profile, $job);

        $this->assertSame('18000.00', $resolved);
    }

    public function test_resolves_service_price_when_no_package_on_job(): void
    {
        $cat = ServiceCategory::query()->create([
            'name' => 'Electrical',
            'slug' => 'electrical-resolver',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Wiring',
            'slug' => 'wiring-resolver',
            'price' => 9000,
            'avg_hours' => 3,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $customer = User::factory()->create(['user_type' => UserType::User]);
        $country = Country::query()->create([
            'name' => 'Nigeria', 'code' => 'NG', 'phone_code' => '+234',
            'currency_code' => 'NGN', 'currency_symbol' => 'N', 'is_active' => true, 'sort_order' => 0,
        ]);

        $profile = ArtisanProfile::factory()->create([
            'preferred_catalog_service_id' => null,
        ]);

        ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'status' => 'active',
            'price_type' => 'fixed',
            'price_amount' => 22000,
        ]);

        $job = Job::query()->create([
            'customer_id' => $customer->id,
            'service_category_id' => $cat->id,
            'service_id' => $service->id,
            'service_package_id' => null,
            'country_id' => $country->id,
            'title' => 'Rewire room',
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Dispatching,
        ]);

        $profile->load(['services.packages']);

        $resolved = app(ArtisanProfileOfferResolver::class)->resolveForJob($profile, $job);

        $this->assertSame('22000.00', $resolved);
    }
}
