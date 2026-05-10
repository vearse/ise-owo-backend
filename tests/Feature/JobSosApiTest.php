<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Models\Job;
use App\Models\JobSosAlert;
use App\Models\Lga;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServicePackage;
use App\Models\State;
use App\Models\User;
use App\Models\UserLocation;
use App\Services\Admin\AdminJobIndexQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JobSosApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    /**
     * @return array{country: Country, state: State, lga: Lga, cat: ServiceCategory, service: Service, package: ServicePackage}
     */
    private function seedLocationAndCatalog(): array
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
            'slug' => 'plumbing-sos-test',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Toilet repair',
            'slug' => 'toilet-repair-sos',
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

        return compact('country', 'state', 'lga', 'cat', 'service', 'package');
    }

    private function createApprovedArtisan(Lga $lga, ServiceCategory $cat, Service $service): User
    {
        $artisan = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $artisan->id,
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

        return $artisan;
    }

    /**
     * @return array{0: User, 1: User, 2: string}
     */
    private function createInProgressPublishedJob(): array
    {
        $x = $this->seedLocationAndCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan = $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '12 Balogun Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = (string) $create->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => 'The guest bathroom toilet is leaking from the base and needs repair.',
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-01',
            'scheduled_time' => '09:30',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        Sanctum::actingAs($artisan);
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/accept")->assertOk();
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/start")->assertOk();
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/arrived")->assertOk();

        Sanctum::actingAs($customer);
        $this->postJson("/api/v1/jobs/{$uuid}/acknowledge-work-started")->assertOk();

        return [$customer, $artisan, $uuid];
    }

    public function test_customer_can_start_sos_ping_and_end(): void
    {
        [$customer, $artisan, $uuid] = $this->createInProgressPublishedJob();

        Sanctum::actingAs($customer);
        $sos = $this->postJson("/api/v1/jobs/{$uuid}/sos", [
            'latitude' => 6.5244,
            'longitude' => 3.3792,
            'accuracy' => 12.5,
        ])->assertCreated();

        $alertUuid = (string) $sos->json('data.alert.uuid');
        $this->assertNotSame('', $alertUuid);

        $this->postJson("/api/v1/jobs/{$uuid}/sos/{$alertUuid}/ping", [
            'latitude' => 6.52,
            'longitude' => 3.38,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/sos", [])->assertOk()->assertJsonPath('data.alert.uuid', $alertUuid);

        Sanctum::actingAs($artisan);
        $this->postJson("/api/v1/jobs/{$uuid}/sos/{$alertUuid}/ping", [
            'latitude' => 6.51,
            'longitude' => 3.39,
        ])->assertStatus(403);

        Sanctum::actingAs($customer);
        $this->postJson("/api/v1/jobs/{$uuid}/sos/{$alertUuid}/end")->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/sos/{$alertUuid}/ping", [
            'latitude' => 6.5,
            'longitude' => 3.4,
        ])->assertStatus(422);

        Sanctum::actingAs($customer);
        $sos2 = $this->postJson("/api/v1/jobs/{$uuid}/sos", [])->assertCreated();
        $this->assertNotSame($alertUuid, $sos2->json('data.alert.uuid'));
    }

    public function test_stranger_cannot_raise_sos(): void
    {
        [, , $uuid] = $this->createInProgressPublishedJob();
        $other = User::factory()->create(['user_type' => UserType::User]);
        Sanctum::actingAs($other);
        $this->postJson("/api/v1/jobs/{$uuid}/sos", [])->assertForbidden();
    }

    public function test_admin_job_index_active_scope_sos_open_filters_rows(): void
    {
        $x = $this->seedLocationAndCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan = $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);

        $base = [
            'customer_id' => $customer->id,
            'artisan_id' => $artisan->id,
            'service_category_id' => $x['cat']->id,
            'service_id' => $x['service']->id,
            'title' => 'SOS scope job',
            'description' => 'x',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::InProgress,
        ];

        $withSos = Job::query()->create($base + ['uuid' => (string) Str::uuid()]);
        $withoutSos = Job::query()->create($base + ['uuid' => (string) Str::uuid()]);

        JobSosAlert::query()->create([
            'uuid' => (string) Str::uuid(),
            'job_id' => $withSos->id,
            'raised_by_user_id' => $customer->id,
            'role' => 'customer',
            'started_at' => now(),
            'ended_at' => null,
        ]);

        $query = new AdminJobIndexQuery;
        $request = Request::create('/admin/jobs', 'GET', [
            'status' => 'active',
            'active_scope' => 'sos_open',
            'per_page' => 20,
        ]);

        $paginator = $query->paginate($request);
        $uuids = array_column($paginator->items(), 'uuid');

        $this->assertCount(1, $uuids);
        $this->assertSame($withSos->uuid, $uuids[0]);
        $this->assertNotContains($withoutSos->uuid, $uuids);
    }
}
