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
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AdminArtisanServiceVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    /**
     * @return array{profile: ArtisanProfile, service: ArtisanService}
     */
    private function artisanWithActiveService(): array
    {
        $country = Country::query()->create([
            'name' => 'Nigeria', 'code' => 'NG', 'phone_code' => '+234',
            'currency_code' => 'NGN', 'currency_symbol' => 'N', 'is_active' => true, 'sort_order' => 0,
        ]);
        $state = State::query()->create([
            'country_id' => $country->id, 'name' => 'Lagos', 'code' => 'LA', 'is_active' => true,
        ]);
        $lga = Lga::query()->create(['state_id' => $state->id, 'name' => 'Ikeja', 'is_active' => true]);

        $cat = ServiceCategory::query()->create([
            'name' => 'Plumbing',
            'slug' => 'plumbing-admin-vis',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $catalogService = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Leak fix',
            'slug' => 'leak-fix-admin-vis',
            'price' => 5000,
            'avg_hours' => 1,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $artisanUser = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $artisanUser->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'base_lga_id' => $lga->id,
            'base_state_id' => $lga->state_id,
        ]);

        $service = ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $catalogService->id,
            'service_category_id' => $cat->id,
            'status' => 'active',
            'is_hidden_from_customers' => false,
        ]);

        return compact('profile', 'service');
    }

    #[Test]
    public function operations_admin_can_hide_service_from_customers(): void
    {
        ['profile' => $profile, 'service' => $svc] = $this->artisanWithActiveService();

        $admin = Admin::query()->create([
            'name' => 'Ops',
            'email' => 'ops-visibility@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('operations_admin');

        $this->actingAs($admin, 'admin');

        $this->patch(route('admin.artisans.services.visibility', [
            'artisan' => $profile,
            'artisan_service' => $svc,
        ]), [
            'is_hidden_from_customers' => true,
        ])->assertRedirect();

        $this->assertTrue($svc->fresh()->is_hidden_from_customers);
    }

    #[Test]
    public function support_admin_without_artisans_update_cannot_toggle(): void
    {
        ['profile' => $profile, 'service' => $svc] = $this->artisanWithActiveService();

        $admin = Admin::query()->create([
            'name' => 'Support',
            'email' => 'support-vis@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('support_admin');

        $this->actingAs($admin, 'admin');

        $this->patch(route('admin.artisans.services.visibility', [
            'artisan' => $profile,
            'artisan_service' => $svc,
        ]), [
            'is_hidden_from_customers' => true,
        ])->assertForbidden();
    }
}
