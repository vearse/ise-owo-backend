<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServicePackage;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AdminCatalogCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->seed(RolesAndPermissionsSeeder::class);
        Cache::put('api:v1:services_catalog_v8', ['cached' => true], 60);
    }

    private function superAdmin(): Admin
    {
        return Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();
    }

    #[Test]
    public function super_admin_can_create_service_with_packages_and_clear_cache(): void
    {
        $cat = ServiceCategory::query()->create([
            'name' => 'Cleaning',
            'slug' => 'cleaning-crud',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.catalog.services.store', $cat), [
                'name' => 'Office clean',
                'price' => 5000,
                'avg_hours' => 2,
                'packages' => [
                    [
                        'name' => 'Small office',
                        'description' => 'Up to 10 desks',
                        'price' => 8000,
                        'estimated_hours' => 3,
                        'requires_materials' => false,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.catalog.index'));

        $service = Service::query()->where('slug', 'office-clean')->first();
        $this->assertNotNull($service);
        $this->assertSame('Office clean', $service->name);
        $this->assertTrue($service->is_active);
        $this->assertCount(1, $service->packages);
        $this->assertSame('Small office', $service->packages->first()->name);
        $this->assertFalse(Cache::has('api:v1:services_catalog_v8'));
    }

    #[Test]
    public function super_admin_can_update_service_packages(): void
    {
        $cat = ServiceCategory::query()->create([
            'name' => 'Plumbing',
            'slug' => 'plumb-crud',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Leak fix',
            'slug' => 'leak-fix',
            'price' => 3000,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $pkg = ServicePackage::query()->create([
            'service_id' => $service->id,
            'name' => 'Basic',
            'price' => 3000,
            'estimated_hours' => 1,
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($this->superAdmin(), 'admin')
            ->patch(route('admin.catalog.services.update', $service), [
                'name' => 'Leak fix pro',
                'price' => 3500,
                'packages' => [
                    [
                        'id' => $pkg->id,
                        'name' => 'Basic updated',
                        'description' => 'Updated tier',
                        'price' => 4000,
                        'estimated_hours' => 1.5,
                        'requires_materials' => true,
                    ],
                    [
                        'name' => 'Premium',
                        'description' => 'Full repair',
                        'price' => 9000,
                        'estimated_hours' => 3,
                        'requires_materials' => false,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.catalog.index'));

        $service->refresh();
        $this->assertSame('Leak fix pro', $service->name);
        $this->assertCount(2, $service->packages()->get());
        $this->assertSame('Basic updated', $pkg->fresh()->name);
        $this->assertTrue((bool) $pkg->fresh()->requires_materials);
    }

    #[Test]
    public function super_admin_can_toggle_service_active(): void
    {
        $cat = ServiceCategory::query()->create([
            'name' => 'Electrical',
            'slug' => 'elec-crud',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Wiring',
            'slug' => 'wiring',
            'price' => 10000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($this->superAdmin(), 'admin')
            ->from(route('admin.catalog.index'))
            ->patch(route('admin.catalog.services.active', $service), ['is_active' => false])
            ->assertRedirect(route('admin.catalog.index'));

        $this->assertFalse($service->fresh()->is_active);
    }
}
