<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\Country;
use App\Models\Lga;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use App\Models\UserKyc;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ArtisanReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_readiness_gates_reflect_setup(): void
    {
        $country = Country::query()->create([
            'name' => 'Nigeria', 'code' => 'NG', 'phone_code' => '+234',
            'currency_code' => 'NGN', 'currency_symbol' => 'N', 'is_active' => true, 'sort_order' => 0,
        ]);
        $state = State::query()->create([
            'country_id' => $country->id, 'name' => 'Lagos', 'code' => 'LA', 'is_active' => true,
        ]);
        $lga = Lga::query()->create(['state_id' => $state->id, 'name' => 'Ikeja', 'is_active' => true]);

        $user = User::factory()->create([
            'user_type' => UserType::Artisan,
            'avatar' => 'https://example.com/a.jpg',
            'email_verified_at' => now(),
        ]);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $user->id,
            'profile_status' => 'incomplete',
            'whatsapp_number' => '+2348012345678',
            'whatsapp_verified' => true,
        ]);
        UserKyc::query()->create([
            'user_id' => $user->id,
            'nin_verified' => true,
            'nin_status' => 'verified',
        ]);

        $cat = ServiceCategory::query()->create([
            'name' => 'Plumbing',
            'slug' => 'plumbing-test',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $svc = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Pipe fix',
            'slug' => 'pipe-fix-test',
            'description' => 'Test',
            'icon' => null,
            'price' => 5000,
            'sort_order' => 1,
            'is_active' => true,
            'avg_hours' => 2,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/artisan/services', [
            'service_id' => $svc->id,
            'packages' => [
                ['name' => 'Standard', 'price' => 5000],
            ],
        ])->assertCreated();
        $this->assertSame($svc->id, (int) $profile->fresh()->preferred_catalog_service_id);

        $res = $this->getJson('/api/v1/artisan/profile/readiness')->assertOk();
        $this->assertFalse($res->json('data.steps.coverage_area'));

        $profile->forceFill(['base_lga_id' => $lga->id, 'base_state_id' => $state->id])->save();

        $res2 = $this->getJson('/api/v1/artisan/profile/readiness')->assertOk();
        $this->assertTrue($res2->json('data.steps.email_verified'));
        $this->assertTrue($res2->json('data.steps.nin_verified'));
        $this->assertTrue($res2->json('data.steps.service_selected'));
        $this->assertTrue($res2->json('data.steps.preferred_service'));
        $this->assertTrue($res2->json('data.steps.coverage_area'));
        $this->assertTrue($res2->json('data.is_ready'));
        $this->assertTrue($res2->json('data.can_submit_for_review'));
    }
}
