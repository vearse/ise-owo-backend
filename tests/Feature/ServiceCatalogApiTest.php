<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServicePackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ServiceCatalogApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_services_returns_grouped_categories_with_services_icon_and_price(): void
    {
        Cache::forget('api:v1:services_catalog_v7');

        $category = ServiceCategory::query()->create([
            'name' => 'Plumbing',
            'slug' => 'plumbing',
            'group' => 'Skilled Trades',
            'description' => 'Plumbing work',
            'icon' => 'wrench',
            'color' => '#1a6b4a',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $svc1 = Service::query()->create([
            'service_category_id' => $category->id,
            'name' => 'Leak repair',
            'slug' => 'leak-repair',
            'description' => 'Fix leaks',
            'icon' => 'droplet',
            'price' => 12500.50,
            'sort_order' => 1,
        ]);

        Service::query()->create([
            'service_category_id' => $category->id,
            'name' => 'Pipe install',
            'slug' => 'pipe-install',
            'description' => null,
            'icon' => 'pipe',
            'price' => 99.00,
            'sort_order' => 2,
        ]);

        ServicePackage::query()->create([
            'service_id' => $svc1->id,
            'name' => 'Standard',
            'label' => 'STD',
            'description' => 'Typical leak fix',
            'price' => 5000.00,
            'estimated_hours' => 2.50,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        ServicePackage::query()->create([
            'service_id' => $svc1->id,
            'name' => 'Hidden inactive',
            'label' => null,
            'description' => null,
            'price' => 1.00,
            'estimated_hours' => 1.00,
            'sort_order' => 99,
            'is_active' => false,
        ]);

        $response = $this->getJson('/api/v1/services');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'groups' => [
                        [
                            'key',
                            'label',
                            'categories' => [
                                [
                                    'id',
                                    'name',
                                    'slug',
                                    'group',
                                    'icon',
                                    'color',
                                    'sort_order',
                                    'services' => [
                                        [
                                            'id',
                                            'name',
                                            'slug',
                                            'icon',
                                            'price',
                                            'sort_order',
                                            'avg_hours',
                                            'packages' => [
                                                [
                                                    'id',
                                                    'service_id',
                                                    'name',
                                                    'label',
                                                    'description',
                                                    'price',
                                                    'estimated_hours',
                                                    'sort_order',
                                                    'is_active',
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ]);

        $response->assertJsonPath('data.groups.0.categories.0.services.0.icon', 'droplet');
        $response->assertJsonPath('data.groups.0.categories.0.services.0.price', '12500.50');
        $response->assertJsonPath('data.groups.0.categories.0.services.1.slug', 'pipe-install');
        $response->assertJsonPath('data.groups.0.categories.0.services.1.price', '99.00');
        $this->assertCount(2, $response->json('data.groups.0.categories.0.services'));

        $packages = $response->json('data.groups.0.categories.0.services.0.packages');
        $this->assertIsArray($packages);
        $this->assertCount(1, $packages);
        $this->assertSame('Standard', $packages[0]['name']);
        $this->assertTrue($packages[0]['is_active']);
    }

    public function test_category_with_no_services_returns_empty_services_array(): void
    {
        Cache::forget('api:v1:services_catalog_v7');

        ServiceCategory::query()->create([
            'name' => 'Empty cat',
            'slug' => 'empty-cat',
            'group' => 'Other',
            'description' => 'No services',
            'icon' => 'box',
            'color' => null,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $response = $this->getJson('/api/v1/services');

        $response->assertOk();
        $this->assertSame([], $response->json('data.groups.0.categories.0.services'));
    }

    public function test_inactive_services_are_excluded_from_catalog(): void
    {
        Cache::forget('api:v1:services_catalog_v9');

        $category = ServiceCategory::query()->create([
            'name' => 'Electrical',
            'slug' => 'electrical-inactive-test',
            'group' => 'Skilled Trades',
            'description' => 'Electrical work',
            'icon' => 'bolt',
            'color' => '#1a6b4a',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Service::query()->create([
            'service_category_id' => $category->id,
            'name' => 'Active wiring',
            'slug' => 'active-wiring',
            'price' => 10000,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Service::query()->create([
            'service_category_id' => $category->id,
            'name' => 'Retired wiring',
            'slug' => 'retired-wiring',
            'price' => 10000,
            'sort_order' => 2,
            'is_active' => false,
        ]);

        $response = $this->getJson('/api/v1/services')->assertOk();

        $serviceNames = collect($response->json('data.groups.0.categories.0.services'))
            ->pluck('name')
            ->all();

        $this->assertSame(['Active wiring'], $serviceNames);
    }
}
