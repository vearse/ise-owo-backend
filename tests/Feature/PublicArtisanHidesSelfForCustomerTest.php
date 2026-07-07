<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Models\Lga;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PublicArtisanHidesSelfForCustomerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    private function seedCatalog(): array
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
            'slug' => 'plumbing-public-self',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Leak fix',
            'slug' => 'leak-fix',
            'price' => 5000,
            'avg_hours' => 1,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        return compact('lga', 'cat', 'service');
    }

    private function approvedArtisanUser($lga, $cat, $service): User
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $user->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'base_lga_id' => $lga->id,
            'base_state_id' => $lga->state_id,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'status' => 'active',
        ]);

        return $user;
    }

    public function test_authenticated_viewer_does_not_see_own_artisan_profile_in_public_index(): void
    {
        $x = $this->seedCatalog();
        $self = $this->approvedArtisanUser($x['lga'], $x['cat'], $x['service']);
        $other = $this->approvedArtisanUser($x['lga'], $x['cat'], $x['service']);

        $selfProfileId = ArtisanProfile::query()->where('user_id', $self->id)->value('id');
        $otherProfileId = ArtisanProfile::query()->where('user_id', $other->id)->value('id');

        Sanctum::actingAs($self);

        $res = $this->getJson('/api/v1/artisans')->assertOk();
        $ids = collect($res->json('data.data'))->pluck('id')->all();

        $this->assertNotContains($selfProfileId, $ids);
        $this->assertContains($otherProfileId, $ids);
    }

    public function test_unauthenticated_requests_cannot_browse_artisans(): void
    {
        $x = $this->seedCatalog();
        $artisan = $this->approvedArtisanUser($x['lga'], $x['cat'], $x['service']);
        $profileId = (int) ArtisanProfile::query()->where('user_id', $artisan->id)->value('id');

        $this->getJson('/api/v1/artisans')->assertUnauthorized();
        $this->getJson("/api/v1/artisans/{$profileId}")->assertUnauthorized();
        $this->getJson("/api/v1/artisans/{$profileId}/reviews")->assertUnauthorized();
    }

    public function test_authenticated_customer_sees_approved_artisans_in_index(): void
    {
        $x = $this->seedCatalog();
        $a = $this->approvedArtisanUser($x['lga'], $x['cat'], $x['service']);
        $b = $this->approvedArtisanUser($x['lga'], $x['cat'], $x['service']);
        $customer = User::factory()->create(['user_type' => UserType::User]);

        Sanctum::actingAs($customer);

        $res = $this->getJson('/api/v1/artisans')->assertOk();
        $ids = collect($res->json('data.data'))->pluck('id')->all();

        $this->assertContains(ArtisanProfile::query()->where('user_id', $a->id)->value('id'), $ids);
        $this->assertContains(ArtisanProfile::query()->where('user_id', $b->id)->value('id'), $ids);
    }

    public function test_index_filters_by_service_id_and_state_id(): void
    {
        $x = $this->seedCatalog();
        $state = State::query()->whereKey($x['lga']->state_id)->firstOrFail();

        $otherState = State::query()->create([
            'country_id' => $state->country_id,
            'name' => 'Abuja',
            'code' => 'AB',
            'is_active' => true,
        ]);
        $otherLga = Lga::query()->create(['state_id' => $otherState->id, 'name' => 'Garki', 'is_active' => true]);

        $inState = $this->approvedArtisanUser($x['lga'], $x['cat'], $x['service']);
        $otherStateUser = User::factory()->create(['user_type' => UserType::Artisan]);
        $otherProfile = ArtisanProfile::query()->create([
            'user_id' => $otherStateUser->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'base_lga_id' => $otherLga->id,
            'base_state_id' => $otherState->id,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $otherProfile->id,
            'service_id' => $x['service']->id,
            'service_category_id' => $x['cat']->id,
            'status' => 'active',
        ]);

        $customer = User::factory()->create(['user_type' => UserType::User]);
        Sanctum::actingAs($customer);

        $res = $this->getJson('/api/v1/artisans?'.http_build_query([
            'service_id' => $x['service']->id,
            'state_id' => $state->id,
            'available' => 1,
        ]))->assertOk();

        $ids = collect($res->json('data.data'))->pluck('id')->all();
        $inStateProfileId = (int) ArtisanProfile::query()->where('user_id', $inState->id)->value('id');

        $this->assertContains($inStateProfileId, $ids);
        $this->assertNotContains($otherProfile->id, $ids);
    }

    public function test_authenticated_viewer_gets_404_for_own_public_portfolio(): void
    {
        $x = $this->seedCatalog();
        $self = $this->approvedArtisanUser($x['lga'], $x['cat'], $x['service']);
        $profileId = (int) ArtisanProfile::query()->where('user_id', $self->id)->value('id');

        Sanctum::actingAs($self);

        $this->getJson("/api/v1/artisans/{$profileId}")->assertNotFound();
    }

    public function test_authenticated_viewer_can_load_another_artisans_public_portfolio(): void
    {
        $x = $this->seedCatalog();
        $self = $this->approvedArtisanUser($x['lga'], $x['cat'], $x['service']);
        $other = $this->approvedArtisanUser($x['lga'], $x['cat'], $x['service']);
        $otherProfileId = (int) ArtisanProfile::query()->where('user_id', $other->id)->value('id');

        Sanctum::actingAs($self);

        $this->getJson("/api/v1/artisans/{$otherProfileId}")->assertOk()
            ->assertJsonPath('data.portfolio.id', $otherProfileId);
    }

    public function test_customer_can_load_artisan_profile_by_hyphenated_username(): void
    {
        $x = $this->seedCatalog();
        $artisan = $this->approvedArtisanUser($x['lga'], $x['cat'], $x['service']);
        $profileId = (int) ArtisanProfile::query()->where('user_id', $artisan->id)->value('id');
        $artisan->forceFill(['username' => 'john-doe-plumber'])->save();

        $customer = User::factory()->create(['user_type' => UserType::User]);
        Sanctum::actingAs($customer);

        $this->getJson('/api/v1/artisans/john-doe-plumber')->assertOk()
            ->assertJsonPath('data.portfolio.id', $profileId);
    }
}
