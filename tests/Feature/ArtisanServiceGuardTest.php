<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Models\Lga;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use App\Enums\UserType;
use App\Services\Artisan\ArtisanServiceService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ArtisanServiceGuardTest extends TestCase
{
    use RefreshDatabase;

    private function profileWithServices(): array
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $country = Country::query()->create([
            'name' => 'Nigeria', 'code' => 'NG', 'phone_code' => '+234',
            'currency_code' => 'NGN', 'currency_symbol' => 'N', 'is_active' => true, 'sort_order' => 0,
        ]);
        $state = State::query()->create(['country_id' => $country->id, 'name' => 'Lagos', 'code' => 'LA', 'is_active' => true]);
        $lga = Lga::query()->create(['state_id' => $state->id, 'name' => 'Ikeja', 'is_active' => true]);
        $cat = ServiceCategory::query()->create(['name' => 'Plumbing', 'slug' => 'plumb-guard', 'is_active' => true, 'sort_order' => 1]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Fix tap',
            'slug' => 'fix-tap-guard',
            'price' => 5000,
            'avg_hours' => 1,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $user->id,
            'profile_status' => 'approved',
            'base_lga_id' => $lga->id,
            'base_state_id' => $lga->state_id,
            'preferred_catalog_service_id' => $service->id,
        ]);
        $offering = ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'title' => 'Tap repair',
            'status' => 'active',
            'is_primary' => true,
            'uuid' => (string) Str::uuid(),
        ]);

        return [$profile, $offering];
    }

    public function test_cannot_pause_preferred_service(): void
    {
        [, $offering] = $this->profileWithServices();

        $this->expectException(ValidationException::class);
        app(ArtisanServiceService::class)->pause($offering);
    }

    public function test_cannot_delete_primary_service(): void
    {
        [, $offering] = $this->profileWithServices();

        $this->expectException(ValidationException::class);
        app(ArtisanServiceService::class)->delete($offering);
    }
}
