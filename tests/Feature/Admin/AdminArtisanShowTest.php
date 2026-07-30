<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\UserType;
use App\Models\Admin;
use App\Models\ArtisanAvailability;
use App\Models\ArtisanProfile;
use App\Models\Country;
use App\Models\Lga;
use App\Models\State;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AdminArtisanShowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function superAdmin(): Admin
    {
        return Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();
    }

    #[Test]
    public function artisan_show_includes_weekly_availability(): void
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
        $lga = Lga::query()->create([
            'state_id' => $state->id,
            'name' => 'Ikeja',
            'is_active' => true,
        ]);
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $user->id,
            'base_state_id' => $state->id,
            'base_lga_id' => $lga->id,
            'profile_status' => 'approved',
            'is_available' => true,
        ]);
        ArtisanAvailability::query()->create([
            'artisan_profile_id' => $profile->id,
            'day_of_week' => 1,
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'is_available' => true,
        ]);
        ArtisanAvailability::query()->create([
            'artisan_profile_id' => $profile->id,
            'day_of_week' => 0,
            'start_time' => '00:00:00',
            'end_time' => '00:00:00',
            'is_available' => false,
        ]);

        $this->actingAs($this->superAdmin(), 'admin')
            ->get(route('admin.artisans.show', $profile))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Artisans/Show')
                ->has('profile.weekly_availability', 2)
                ->where('profile.weekly_availability.0.day_label', 'Sunday')
                ->where('profile.weekly_availability.0.is_available', false)
                ->where('profile.weekly_availability.1.day_label', 'Monday')
                ->where('profile.weekly_availability.1.start_time', '09:00')
                ->where('profile.weekly_availability.1.end_time', '17:00'));
    }
}
