<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\UserType;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Models\Lga;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AdminArtisanReportStatsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    /** @return array{country: Country, state: State} */
    private function seedNigeriaState(): array
    {
        $country = Country::query()->create([
            'name' => 'Nigeria',
            'code' => 'NG',
            'phone_code' => '+234',
            'currency_code' => 'NGN',
            'currency_symbol' => 'N',
            'is_active' => true,
            'sort_order' => 0,
        ]);
        $state = State::query()->create([
            'country_id' => $country->id,
            'name' => 'Lagos',
            'code' => 'LA',
            'is_active' => true,
        ]);

        return ['country' => $country, 'state' => $state];
    }

    private function superAdmin(): Admin
    {
        return Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();
    }

    #[Test]
    public function reports_index_page_includes_period_summary(): void
    {
        $this->actingAs($this->superAdmin(), 'admin')
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reports/Index')
                ->missing('artisan_stats')
                ->has('summary.jobs_created')
                ->has('summary.customers_signed_up')
                ->has('summary.artisans_touched'));
    }

    #[Test]
    public function reports_page_includes_artisan_stats_grouped_by_category_service_and_state(): void
    {
        ['state' => $lagos] = $this->seedNigeriaState();
        $category = ServiceCategory::query()->create([
            'name' => 'Plumbing',
            'slug' => 'plumbing-report-'.uniqid(),
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $category->id,
            'name' => 'Pipe repair',
            'slug' => 'pipe-repair-'.uniqid(),
            'price' => 5000,
            'avg_hours' => 2,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $approvedUser = User::factory()->create(['user_type' => UserType::Artisan]);
        $approvedProfile = ArtisanProfile::query()->create([
            'user_id' => $approvedUser->id,
            'profile_status' => 'approved',
            'base_state_id' => $lagos->id,
            'is_available' => true,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $approvedProfile->id,
            'service_id' => $service->id,
            'service_category_id' => $category->id,
            'status' => 'active',
        ]);

        $pendingUser = User::factory()->create(['user_type' => UserType::Artisan]);
        $pendingProfile = ArtisanProfile::query()->create([
            'user_id' => $pendingUser->id,
            'profile_status' => 'pending_review',
            'base_state_id' => $lagos->id,
            'is_available' => true,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $pendingProfile->id,
            'service_id' => $service->id,
            'service_category_id' => $category->id,
            'status' => 'active',
        ]);

        $this->actingAs($this->superAdmin(), 'admin')
            ->get(route('admin.reports.statistics', ['profile_status' => 'approved']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reports/Statistics')
                ->where('artisan_stats.profile_status', 'approved')
                ->has('artisan_stats.summary')
                ->where('artisan_stats.summary.total_profiles', 1)
                ->where('artisan_stats.summary.with_active_services', 1)
                ->where('artisan_stats.summary.with_base_state', 1)
                ->where('artisan_stats.summary.categories', 1)
                ->where('artisan_stats.summary.services', 1)
                ->where('artisan_stats.summary.states', 1)
                ->has('artisan_stats.by_category', 1)
                ->where('artisan_stats.by_category.0.id', $category->id)
                ->where('artisan_stats.by_category.0.total', 1)
                ->has('artisan_stats.by_service', 1)
                ->where('artisan_stats.by_service.0.id', $service->id)
                ->where('artisan_stats.by_service.0.category_id', $category->id)
                ->where('artisan_stats.by_service.0.total', 1)
                ->has('artisan_stats.by_state', 1)
                ->where('artisan_stats.by_state.0.id', $lagos->id)
                ->where('artisan_stats.by_state.0.total', 1));
    }

    #[Test]
    public function artisan_list_can_filter_by_service_and_state_from_report_drill_down(): void
    {
        ['state' => $lagos] = $this->seedNigeriaState();
        $category = ServiceCategory::query()->create([
            'name' => 'Electrical',
            'slug' => 'electrical-report-'.uniqid(),
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $category->id,
            'name' => 'Wiring',
            'slug' => 'wiring-report-'.uniqid(),
            'price' => 5000,
            'avg_hours' => 2,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $matchUser = User::factory()->create(['user_type' => UserType::Artisan, 'name' => 'Match Artisan']);
        $matchProfile = ArtisanProfile::query()->create([
            'user_id' => $matchUser->id,
            'profile_status' => 'approved',
            'base_state_id' => $lagos->id,
            'is_available' => true,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $matchProfile->id,
            'service_id' => $service->id,
            'service_category_id' => $category->id,
            'status' => 'active',
        ]);

        $otherUser = User::factory()->create(['user_type' => UserType::Artisan, 'name' => 'Other Artisan']);
        ArtisanProfile::query()->create([
            'user_id' => $otherUser->id,
            'profile_status' => 'approved',
            'base_state_id' => $lagos->id,
            'is_available' => true,
        ]);

        $this->actingAs($this->superAdmin(), 'admin')
            ->get('/admin/artisans?profile_status=approved&service_id='.$service->id.'&base_state_id='.$lagos->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Artisans/Index')
                ->where('filters.service_id', (string) $service->id)
                ->where('filters.base_state_id', (string) $lagos->id)
                ->where('filter_labels.service_name', 'Wiring')
                ->where('filter_labels.state_name', 'Lagos')
                ->has('profilesPaginator.data', 1)
                ->where('profilesPaginator.data.0.user.name', 'Match Artisan'));
    }

    #[Test]
    public function artisan_list_can_filter_by_service_category_from_report_drill_down(): void
    {
        ['state' => $lagos] = $this->seedNigeriaState();
        $category = ServiceCategory::query()->create([
            'name' => 'Cleaning',
            'slug' => 'cleaning-report-'.uniqid(),
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $category->id,
            'name' => 'Deep clean',
            'slug' => 'deep-clean-'.uniqid(),
            'price' => 5000,
            'avg_hours' => 2,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $matchUser = User::factory()->create(['user_type' => UserType::Artisan, 'name' => 'Cleaner One']);
        $matchProfile = ArtisanProfile::query()->create([
            'user_id' => $matchUser->id,
            'profile_status' => 'approved',
            'base_state_id' => $lagos->id,
            'is_available' => true,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $matchProfile->id,
            'service_id' => $service->id,
            'service_category_id' => $category->id,
            'status' => 'active',
        ]);

        $otherCategory = ServiceCategory::query()->create([
            'name' => 'Gardening',
            'slug' => 'gardening-report-'.uniqid(),
            'is_active' => true,
            'sort_order' => 2,
        ]);
        $otherService = Service::query()->create([
            'service_category_id' => $otherCategory->id,
            'name' => 'Lawn care',
            'slug' => 'lawn-care-'.uniqid(),
            'price' => 4000,
            'avg_hours' => 1,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $otherUser = User::factory()->create(['user_type' => UserType::Artisan, 'name' => 'Gardener One']);
        $otherProfile = ArtisanProfile::query()->create([
            'user_id' => $otherUser->id,
            'profile_status' => 'approved',
            'base_state_id' => $lagos->id,
            'is_available' => true,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $otherProfile->id,
            'service_id' => $otherService->id,
            'service_category_id' => $otherCategory->id,
            'status' => 'active',
        ]);

        $this->actingAs($this->superAdmin(), 'admin')
            ->get('/admin/artisans?profile_status=approved&service_category_id='.$category->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Artisans/Index')
                ->where('filters.service_category_id', (string) $category->id)
                ->where('filter_labels.service_category_name', 'Cleaning')
                ->has('profilesPaginator.data', 1)
                ->where('profilesPaginator.data.0.user.name', 'Cleaner One'));
    }

    #[Test]
    public function state_filter_shows_lga_breakdown_on_statistics_page(): void
    {
        ['state' => $lagos] = $this->seedNigeriaState();
        $ikeja = Lga::query()->create(['state_id' => $lagos->id, 'name' => 'Ikeja', 'is_active' => true]);
        $lekki = Lga::query()->create(['state_id' => $lagos->id, 'name' => 'Lekki', 'is_active' => true]);

        $ikejaUser = User::factory()->create(['user_type' => UserType::Artisan]);
        ArtisanProfile::query()->create([
            'user_id' => $ikejaUser->id,
            'profile_status' => 'approved',
            'base_state_id' => $lagos->id,
            'base_lga_id' => $ikeja->id,
            'is_available' => true,
        ]);

        $lekkiUser = User::factory()->create(['user_type' => UserType::Artisan]);
        ArtisanProfile::query()->create([
            'user_id' => $lekkiUser->id,
            'profile_status' => 'approved',
            'base_state_id' => $lagos->id,
            'base_lga_id' => $lekki->id,
            'is_available' => true,
        ]);

        $this->actingAs($this->superAdmin(), 'admin')
            ->get(route('admin.reports.statistics', ['profile_status' => 'approved', 'state_id' => $lagos->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reports/Statistics')
                ->where('artisan_stats.state_id', (string) $lagos->id)
                ->where('artisan_stats.summary.lgas', 2)
                ->where('artisan_stats.summary.states', 0)
                ->has('artisan_stats.by_lga', 2)
                ->where('artisan_stats.by_state', []));
    }

    #[Test]
    public function artisan_list_can_filter_by_lga_from_report_drill_down(): void
    {
        ['state' => $lagos] = $this->seedNigeriaState();
        $ikeja = Lga::query()->create(['state_id' => $lagos->id, 'name' => 'Ikeja', 'is_active' => true]);
        $lekki = Lga::query()->create(['state_id' => $lagos->id, 'name' => 'Lekki', 'is_active' => true]);

        $matchUser = User::factory()->create(['user_type' => UserType::Artisan, 'name' => 'Ikeja Artisan']);
        ArtisanProfile::query()->create([
            'user_id' => $matchUser->id,
            'profile_status' => 'approved',
            'base_state_id' => $lagos->id,
            'base_lga_id' => $ikeja->id,
            'is_available' => true,
        ]);

        $otherUser = User::factory()->create(['user_type' => UserType::Artisan, 'name' => 'Lekki Artisan']);
        ArtisanProfile::query()->create([
            'user_id' => $otherUser->id,
            'profile_status' => 'approved',
            'base_state_id' => $lagos->id,
            'base_lga_id' => $lekki->id,
            'is_available' => true,
        ]);

        $this->actingAs($this->superAdmin(), 'admin')
            ->get('/admin/artisans?profile_status=approved&base_state_id='.$lagos->id.'&base_lga_id='.$ikeja->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Artisans/Index')
                ->where('filters.base_lga_id', (string) $ikeja->id)
                ->where('filter_labels.lga_name', 'Ikeja')
                ->has('profilesPaginator.data', 1)
                ->where('profilesPaginator.data.0.user.name', 'Ikeja Artisan'));
    }
}
