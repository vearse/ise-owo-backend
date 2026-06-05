<?php

namespace Tests\Feature;

use App\Enums\JobStatus;
use App\Enums\JobPublicationStatus;
use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Models\Job;
use App\Models\JobDispatch;
use App\Models\Lga;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServicePackage;
use App\Models\State;
use App\Models\User;
use App\Models\UserLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class DispatchPoolLgaPriorityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    private function seedLocationAndCatalog(): array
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

        $lga1 = Lga::query()->create(['state_id' => $state->id, 'name' => 'Ikeja', 'is_active' => true]);
        $lga2 = Lga::query()->create(['state_id' => $state->id, 'name' => 'Surulere', 'is_active' => true]);

        $cat = ServiceCategory::query()->create([
            'name' => 'Plumbing',
            'slug' => 'plumbing-job-test-'.uniqid(),
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Toilet repair',
            'slug' => 'toilet-repair-'.uniqid(),
            'price' => 6250,
            'avg_hours' => 2,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $package = ServicePackage::query()->create([
            'service_id' => $service->id,
            'name' => 'Standard',
            'price' => 12500,
            'estimated_hours' => 2,
            'sort_order' => 0,
            'is_active' => true,
        ]);

        return compact('country', 'state', 'lga1', 'lga2', 'cat', 'service', 'package');
    }

    private function seedOtherStateAndLga(): array
    {
        $stateCountry = Country::query()->create([
            'name' => 'Nigeria',
            'code' => 'NG',
            'phone_code' => '+234',
            'currency_code' => 'NGN',
            'currency_symbol' => 'N',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $state2 = State::query()->create([
            'country_id' => $stateCountry->id,
            'name' => 'Ogun',
            'code' => 'OG',
            'is_active' => true,
        ]);

        $lga3 = Lga::query()->create(['state_id' => $state2->id, 'name' => 'Abeokuta', 'is_active' => true]);

        return compact('state2', 'lga3');
    }

    private function createApprovedArtisan($lga, $cat, $service): User
    {
        $artisan = User::factory()->create(['user_type' => UserType::Artisan]);

        ArtisanProfile::query()->create([
            'user_id' => $artisan->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'base_lga_id' => $lga->id,
            'base_state_id' => $lga->state_id,
        ]);

        ArtisanService::query()->create([
            'artisan_profile_id' => $artisan->artisanProfile()->first()->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'status' => 'active',
        ]);

        return $artisan;
    }

    private function createJobAndPublish(array $x, User $customer, UserLocation $loc): Job
    {
        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = $create->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => 'A job description with sufficient length',
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-04',
            'scheduled_time' => '09:30',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        return Job::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function test_dispatch_pool_prioritizes_lga_artisans_and_fills_from_same_state(): void
    {
        config()->set('jobs.broadcast_pool_size', 5);

        $x = $this->seedLocationAndCatalog();

        $customer = User::factory()->create(['user_type' => UserType::User]);

        $lga2 = $x['lga2'];
        $lga1 = $x['lga1'];

        // LGA1 has 2 artisans, state has 5 total artisans (2 in LGA1, 3 in LGA2).
        $artisanLga1a = $this->createApprovedArtisan($lga1, $x['cat'], $x['service']);
        $artisanLga1b = $this->createApprovedArtisan($lga1, $x['cat'], $x['service']);

        $artisanState1 = $this->createApprovedArtisan($lga2, $x['cat'], $x['service']);
        $artisanState2 = $this->createApprovedArtisan($lga2, $x['cat'], $x['service']);
        $artisanState3 = $this->createApprovedArtisan($lga2, $x['cat'], $x['service']);

        // Artisan from other state should never appear because pool eligibility filters by base_state_id.
        $other = $this->seedOtherStateAndLga();
        $this->createApprovedArtisan($other['lga3'], $x['cat'], $x['service']);

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $lga1->id,
            'street_address' => '1 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $job = $this->createJobAndPublish($x, $customer, $loc);

        $dispatches = JobDispatch::query()
            ->where('job_id', $job->id)
            ->where('status', 'sent')
            ->with('artisan.artisanProfile')
            ->get();

        $this->assertCount(5, $dispatches);

        $lga1Count = $dispatches->filter(
            fn (JobDispatch $d): bool => (int) $d->artisan->artisanProfile->base_lga_id === (int) $lga1->id
        )->count();

        $this->assertSame(2, $lga1Count, 'Expected exactly 2 LGA artisans (all available) in the pool.');

        // Everything selected should belong to the same state.
        $this->assertTrue(
            $dispatches->every(fn (JobDispatch $d): bool => (int) $d->artisan->artisanProfile->base_state_id === (int) $x['state']->id),
        );

        // LGA1 artisans should be included.
        $this->assertTrue($dispatches->contains(fn (JobDispatch $d) => (int) $d->artisan_id === (int) $artisanLga1a->id));
        $this->assertTrue($dispatches->contains(fn (JobDispatch $d) => (int) $d->artisan_id === (int) $artisanLga1b->id));
        $this->assertTrue($dispatches->contains(fn (JobDispatch $d) => in_array((int) $d->artisan_id, [
            (int) $artisanState1->id,
            (int) $artisanState2->id,
            (int) $artisanState3->id,
        ], true)));
    }

    public function test_dispatch_pool_includes_at_least_three_lga_artisans_when_available(): void
    {
        config()->set('jobs.broadcast_pool_size', 5);

        $x = $this->seedLocationAndCatalog();

        $customer = User::factory()->create(['user_type' => UserType::User]);
        $lga1 = $x['lga1'];
        $lga2 = $x['lga2'];

        // LGA1 has 3 artisans; LGA2 has 2.
        $artisanLga1a = $this->createApprovedArtisan($lga1, $x['cat'], $x['service']);
        $artisanLga1b = $this->createApprovedArtisan($lga1, $x['cat'], $x['service']);
        $artisanLga1c = $this->createApprovedArtisan($lga1, $x['cat'], $x['service']);

        $artisanState1 = $this->createApprovedArtisan($lga2, $x['cat'], $x['service']);
        $artisanState2 = $this->createApprovedArtisan($lga2, $x['cat'], $x['service']);

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $lga1->id,
            'street_address' => '2 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $job = $this->createJobAndPublish($x, $customer, $loc);

        $dispatches = JobDispatch::query()
            ->where('job_id', $job->id)
            ->where('status', 'sent')
            ->with('artisan.artisanProfile')
            ->get();

        $this->assertCount(5, $dispatches);

        $lga1Count = $dispatches->filter(
            fn (JobDispatch $d): bool => (int) $d->artisan->artisanProfile->base_lga_id === (int) $lga1->id
        )->count();

        $this->assertSame(3, $lga1Count, 'Expected at least 3 LGA artisans in the pool when available.');

        $this->assertTrue($dispatches->contains(fn (JobDispatch $d) => (int) $d->artisan_id === (int) $artisanLga1a->id));
        $this->assertTrue($dispatches->contains(fn (JobDispatch $d) => (int) $d->artisan_id === (int) $artisanLga1b->id));
        $this->assertTrue($dispatches->contains(fn (JobDispatch $d) => (int) $d->artisan_id === (int) $artisanLga1c->id));

        // Ensure LGA2 artisans can fill the rest.
        $this->assertTrue($dispatches->contains(fn (JobDispatch $d) => (int) $d->artisan_id === (int) $artisanState1->id));
        $this->assertTrue($dispatches->contains(fn (JobDispatch $d) => (int) $d->artisan_id === (int) $artisanState2->id));
    }
}

