<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\ServiceCollection;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AdminCollectionsPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    #[Test]
    public function operations_admin_can_view_collection_and_report_pages(): void
    {
        ServiceCollection::factory()->create(['name' => 'Test Bundle', 'slug' => 'test-bundle']);

        $admin = Admin::query()->create([
            'name' => 'Ops',
            'email' => 'ops-collections@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('operations_admin');

        $this->actingAs($admin, 'admin');

        $this->get(route('admin.collections.recurring.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Admin/Collections/RecurringPlans/Index'));

        $this->get(route('admin.collections.user-bundles.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Admin/Collections/UserBundles/Index'));

        $this->get(route('admin.collections.managed.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Admin/Collections/ManagedCollections/Index'));

        $this->get(route('admin.catalog.ise-owo-bundles.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Reports/IseOwoBundles/Index')
                ->has('collections', 1));
    }
}
