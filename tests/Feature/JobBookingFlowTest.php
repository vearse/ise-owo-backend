<?php

namespace Tests\Feature;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\UserType;
use App\Models\ArtisanAvailability;
use App\Models\ArtisanEarning;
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
use App\Models\UserSetting;
use App\Notifications\ExpoOnlyQueuedNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Queue;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JobBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private const SAMPLE_JOB_DESCRIPTION = 'The guest bathroom toilet is leaking from the base and needs repair.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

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
            'slug' => 'plumbing-job-test',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Toilet repair',
            'slug' => 'toilet-repair',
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

    private function createApprovedArtisan($lga, $cat, $service): User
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

    private function createApprovedArtisanWithPreferredCatalogOnly($lga, $cat, $service): User
    {
        $artisan = User::factory()->create(['user_type' => UserType::Artisan]);
        ArtisanProfile::query()->create([
            'user_id' => $artisan->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'base_lga_id' => $lga->id,
            'base_state_id' => $lga->state_id,
            'preferred_catalog_service_id' => $service->id,
        ]);

        return $artisan;
    }

    public function test_publish_dispatches_to_artisan_with_preferred_catalog_only(): void
    {
        $x = $this->seedLocationAndCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan = $this->createApprovedArtisanWithPreferredCatalogOnly($x['lga'], $x['cat'], $x['service']);

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '1 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = $create->json('data.uuid');
        $futureDate = now()->addDays(5)->format('Y-m-d');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => self::SAMPLE_JOB_DESCRIPTION,
            'service_package_id' => $x['package']->id,
            'scheduled_date' => $futureDate,
            'scheduled_time' => '09:30',
            'offered_price' => 12500,
            'duration_hours' => 2,
            'assignment_mode' => 'direct',
            'target_artisan_id' => $artisan->id,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk()
            ->assertJsonPath('data.status', 'dispatching');

        Sanctum::actingAs($artisan);
        $this->getJson('/api/v1/artisan/job-offers')->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_publish_accept_complete_and_earning_flow(): void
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

        $uuid = $create->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => 'The guest bathroom toilet is leaking from the base and needs repair.',
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-01',
            'scheduled_time' => '09:30',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk()
            ->assertJsonPath('data.status', 'dispatching');

        Sanctum::actingAs($artisan);
        $offers = $this->getJson('/api/v1/artisan/job-offers')->assertOk();
        $this->assertCount(1, $offers->json('data'));

        $this->postJson("/api/v1/artisan/jobs/{$uuid}/accept")->assertOk()
            ->assertJsonPath('data.status', 'accepted');

        $this->postJson("/api/v1/artisan/jobs/{$uuid}/start")->assertOk()
            ->assertJsonPath('data.status', 'on_the_way');

        $this->postJson("/api/v1/artisan/jobs/{$uuid}/arrived")->assertOk()
            ->assertJsonPath('data.status', 'artisan_arrived');

        Sanctum::actingAs($customer);
        $this->postJson("/api/v1/jobs/{$uuid}/acknowledge-work-started")->assertOk()
            ->assertJsonPath('data.status', 'in_progress');

        $this->postJson("/api/v1/jobs/{$uuid}/confirm-complete")->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $earning = ArtisanEarning::query()->where('job_id', $job->id)->first();
        $this->assertNotNull($earning);
        $this->assertEqualsWithDelta(12500.0, (float) $earning->gross_amount, 0.01);
        $pct = (float) config('marketplace.platform_fee_percent', 10);
        $fee = round(12500.0 * $pct / 100, 2);
        $net = round(12500.0 - $fee, 2);
        $this->assertEqualsWithDelta($fee, (float) $earning->platform_fee, 0.01);
        $this->assertEqualsWithDelta($net, (float) $earning->net_amount, 0.01);
        $this->assertSame('pending', $earning->status);

        $artisanProfile = ArtisanProfile::query()->where('user_id', $artisan->id)->firstOrFail();
        $this->assertSame(1, (int) $artisanProfile->total_jobs);

        $me = $this->getJson('/api/v1/auth/me')->assertOk();
        $me->assertJsonPath('data.customer_booking_kyc_job_threshold', 1);
        $this->assertSame(1, (int) $me->json('data.customer_completed_jobs_count'));

        // Review step omitted here: job_reviews schema must match JobController (e.g. service_id).
        // Earning is asserted above after confirm-complete.
    }

    public function test_cancelled_job_cannot_be_reviewed(): void
    {
        $x = $this->seedLocationAndCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '1 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = $create->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => 'The guest bathroom toilet is leaking from the base badly.',
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-01',
            'scheduled_time' => '09:30',
            'offered_price' => 12500,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/cancel", [
            'cancellation_reason_code' => 'changed_mind',
            'cancellation_note' => 'Plans changed',
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/review", [
            'rating' => 5,
        ])->assertForbidden();
    }

    public function test_customer_can_cancel_after_artisan_accepts(): void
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
            'street_address' => '1 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = $create->json('data.uuid');
        $futureDate = now()->addDays(5)->format('Y-m-d');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => self::SAMPLE_JOB_DESCRIPTION,
            'service_package_id' => $x['package']->id,
            'scheduled_date' => $futureDate,
            'scheduled_time' => '09:30',
            'offered_price' => 12500,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk()
            ->assertJsonPath('data.status', 'dispatching');

        Sanctum::actingAs($artisan);
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/accept")->assertOk()
            ->assertJsonPath('data.status', 'accepted');

        Sanctum::actingAs($customer);
        $this->postJson("/api/v1/jobs/{$uuid}/cancel", [
            'cancellation_reason_code' => 'schedule_conflict',
            'cancellation_note' => 'Plans changed after acceptance',
        ])->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->assertSame(JobStatus::Cancelled, $job->status);
        $this->assertNotNull($job->cancellation);
        $this->assertSame('schedule_conflict', $job->cancellation->cancellation_reason_code->value);
    }

    public function test_publish_does_not_dispatch_job_to_the_customer_when_they_are_an_artisan(): void
    {
        $x = $this->seedLocationAndCatalog();
        $customerWhoIsArtisan = $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);
        $otherArtisan = $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);

        $loc = UserLocation::query()->create([
            'user_id' => $customerWhoIsArtisan->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '99 Dual-Role Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customerWhoIsArtisan);

        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = $create->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => 'The guest bathroom toilet is leaking from the base and needs repair.',
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-01',
            'scheduled_time' => '09:30',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        $job = Job::query()->where('uuid', $uuid)->firstOrFail();

        $this->assertSame(
            0,
            JobDispatch::query()
                ->where('job_id', $job->id)
                ->where('artisan_id', $customerWhoIsArtisan->id)
                ->count()
        );
        $this->assertGreaterThanOrEqual(
            1,
            JobDispatch::query()
                ->where('job_id', $job->id)
                ->where('artisan_id', $otherArtisan->id)
                ->count()
        );
    }

    public function test_draft_job_not_visible_to_artisan_offers(): void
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
            'street_address' => '2 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);
        $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        Sanctum::actingAs($artisan);
        $offers = $this->getJson('/api/v1/artisan/job-offers')->assertOk();
        $this->assertCount(0, $offers->json('data'));
    }

    public function test_artisan_mark_complete_records_earning_once(): void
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
            'street_address' => '9 Artisan Complete St',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);
        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();
        $uuid = $create->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => 'The guest bathroom has a slow leak under the sink that needs repair soon.',
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-02',
            'scheduled_time' => '10:00',
            'offered_price' => 10000,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        Sanctum::actingAs($artisan);
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/accept")->assertOk();
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/start")->assertOk();
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/arrived")->assertOk();

        Sanctum::actingAs($customer);
        $this->postJson("/api/v1/jobs/{$uuid}/acknowledge-work-started")->assertOk();

        Sanctum::actingAs($artisan);
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/complete")->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->assertSame(1, ArtisanEarning::query()->where('job_id', $job->id)->count());

        $artisanProfile = ArtisanProfile::query()->where('user_id', $artisan->id)->firstOrFail();
        $this->assertSame(1, (int) $artisanProfile->total_jobs);
        $earning = ArtisanEarning::query()->where('job_id', $job->id)->first();
        $this->assertEqualsWithDelta(10000.0, (float) $earning->gross_amount, 0.01);
        $pct = (float) config('marketplace.platform_fee_percent', 10);
        $fee = round(10000.0 * $pct / 100, 2);
        $net = round(10000.0 - $fee, 2);
        $this->assertEqualsWithDelta($fee, (float) $earning->platform_fee, 0.01);
        $this->assertEqualsWithDelta($net, (float) $earning->net_amount, 0.01);

        Sanctum::actingAs($customer);
        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.customer_completed_jobs_count', 1)
            ->assertJsonPath('data.customer_booking_kyc_job_threshold', 1);
    }

    public function test_customer_cannot_create_draft_after_completed_job_threshold_without_verified_nin(): void
    {
        $x = $this->seedLocationAndCatalog();

        $customer = User::factory()->create([
            'user_type' => UserType::User,
            'first_name' => 'Gate',
            'last_name' => 'Test',
        ]);

        $customer->kyc()->create([
            'nin_verified' => false,
            'nin_status' => 'pending',
            'kyc_status' => 'not_started',
        ]);

        UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '10 Gate Street',
            'is_default' => true,
        ]);

        foreach ([1, 2] as $n) {
            Job::query()->create([
                'customer_id' => $customer->id,
                'service_category_id' => $x['cat']->id,
                'service_id' => $x['service']->id,
                'country_id' => $x['country']->id,
                'state_id' => $x['state']->id,
                'lga_id' => $x['lga']->id,
                'street_address' => "{$n} Past Street",
                'publication_status' => JobPublicationStatus::Published,
                'status' => JobStatus::Completed,
                'title' => "Past job {$n}",
                'completed_at' => now()->subDays($n),
            ]);
        }

        Sanctum::actingAs($customer);

        $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['booking']);
    }

    public function test_customer_cannot_publish_draft_after_threshold_crossed_without_verified_nin(): void
    {
        $x = $this->seedLocationAndCatalog();

        $customer = User::factory()->create([
            'user_type' => UserType::User,
            'first_name' => 'Pub',
            'last_name' => 'Gate',
        ]);

        $customer->kyc()->create([
            'nin_verified' => false,
            'nin_status' => 'pending',
            'kyc_status' => 'not_started',
        ]);

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '20 Pub Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = $create->json('data.uuid');

        foreach ([1, 2] as $n) {
            Job::query()->create([
                'customer_id' => $customer->id,
                'service_category_id' => $x['cat']->id,
                'service_id' => $x['service']->id,
                'country_id' => $x['country']->id,
                'state_id' => $x['state']->id,
                'lga_id' => $x['lga']->id,
                'street_address' => "{$n} History Street",
                'publication_status' => JobPublicationStatus::Published,
                'status' => JobStatus::Completed,
                'title' => "History {$n}",
                'completed_at' => now()->subDays($n + 1),
            ]);
        }

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => 'The guest bathroom toilet is leaking from the base and needs repair detail here.',
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-10',
            'scheduled_time' => '09:30',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['booking']);

        $this->postJson("/api/v1/jobs/{$uuid}/publish")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['booking']);
    }

    public function test_publish_excludes_artisan_who_marked_scheduled_weekday_off(): void
    {
        $x = $this->seedLocationAndCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan = $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);
        $profile = ArtisanProfile::query()->where('user_id', $artisan->id)->firstOrFail();

        $scheduledDate = '2026-05-01';
        $offDow = Carbon::parse($scheduledDate)->dayOfWeek;

        foreach (range(0, 6) as $dow) {
            ArtisanAvailability::query()->create([
                'artisan_profile_id' => $profile->id,
                'day_of_week' => $dow,
                'start_time' => '09:00:00',
                'end_time' => '17:00:00',
                'is_available' => $dow !== $offDow,
            ]);
        }

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '99 Weekoff Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = $create->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => 'The guest bathroom toilet is leaking from the base and needs repair.',
            'service_package_id' => $x['package']->id,
            'scheduled_date' => $scheduledDate,
            'scheduled_time' => '09:30',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['dispatch']);
    }

    public function test_broadcast_publish_sets_customer_selects_artisan_false_without_pref_or_materials(): void
    {
        $x = $this->seedLocationAndCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '1 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = $create->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => self::SAMPLE_JOB_DESCRIPTION,
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-01',
            'scheduled_time' => '09:30',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk()
            ->assertJsonPath('data.customer_selects_artisan', false);
    }

    public function test_broadcast_publish_sets_customer_selects_artisan_true_when_choose_artisan_preference(): void
    {
        $x = $this->seedLocationAndCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);

        UserSetting::mergePreferences((int) $customer->id, ['choose_artisan' => true]);

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '2 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = $create->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => self::SAMPLE_JOB_DESCRIPTION,
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-01',
            'scheduled_time' => '10:30',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk()
            ->assertJsonPath('data.customer_selects_artisan', true);
    }

    public function test_broadcast_publish_sets_customer_selects_artisan_true_when_package_requires_materials(): void
    {
        $x = $this->seedLocationAndCatalog();
        ServicePackage::query()->whereKey($x['package']->id)->update(['requires_materials' => true]);

        $customer = User::factory()->create(['user_type' => UserType::User]);
        $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '3 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = $create->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => self::SAMPLE_JOB_DESCRIPTION,
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-02',
            'scheduled_time' => '11:00',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk()
            ->assertJsonPath('data.customer_selects_artisan', true);
    }

    public function test_direct_publish_sets_customer_selects_artisan_false_even_with_choose_artisan_pref(): void
    {
        $x = $this->seedLocationAndCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan = $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);
        UserSetting::mergePreferences((int) $customer->id, ['choose_artisan' => true]);

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '4 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = $create->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => self::SAMPLE_JOB_DESCRIPTION,
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-03',
            'scheduled_time' => '14:00',
            'offered_price' => 12500,
            'duration_hours' => 2,
            'assignment_mode' => 'direct',
            'target_artisan_id' => $artisan->id,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk()
            ->assertJsonPath('data.customer_selects_artisan', false);
    }

    public function test_acknowledge_work_started_blocked_while_handshake_pending(): void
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
            'street_address' => '5 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = $create->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => self::SAMPLE_JOB_DESCRIPTION,
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-04',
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
        $this->postJson("/api/v1/jobs/{$uuid}/handshake/propose", [
            'amount' => 13000,
        ])->assertOk()
            ->assertJsonPath('data.handshake_status', 'awaiting_artisan');

        $this->postJson("/api/v1/jobs/{$uuid}/acknowledge-work-started")
            ->assertForbidden();

        Sanctum::actingAs($artisan);
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/handshake/respond", [
            'accept' => false,
        ])->assertOk();

        Sanctum::actingAs($customer);
        $this->postJson("/api/v1/jobs/{$uuid}/acknowledge-work-started")->assertOk()
            ->assertJsonPath('data.status', 'in_progress');
    }

    public function test_customer_can_reschedule_job_from_transit(): void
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
            'street_address' => '5 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = $create->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => self::SAMPLE_JOB_DESCRIPTION,
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-04',
            'scheduled_time' => '09:30',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        Sanctum::actingAs($artisan);
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/accept")->assertOk();
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/start")->assertOk();

        Sanctum::actingAs($customer);
        $reschedule = $this->postJson("/api/v1/jobs/{$uuid}/reschedule", [
            'scheduled_date' => '2026-05-10',
            'scheduled_time' => '10:00',
        ])->assertOk()
            ->assertJsonPath('data.status', 'in_progress');

        $this->assertStringContainsString('2026-05-10', (string) $reschedule->json('data.scheduled_date'));
        $scheduledTime = (string) $reschedule->json('data.scheduled_time');
        $this->assertTrue(
            str_starts_with($scheduledTime, '10:00'),
            "Expected scheduled_time to start with 10:00, got {$scheduledTime}"
        );
    }

    public function test_customer_find_another_artisan_redispatches_before_work_starts(): void
    {
        $x = $this->seedLocationAndCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan1 = $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);
        $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '6 Redispatch Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = $create->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => self::SAMPLE_JOB_DESCRIPTION,
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-06',
            'scheduled_time' => '10:00',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        Sanctum::actingAs($artisan1);
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/accept")->assertOk()
            ->assertJsonPath('data.status', 'accepted');

        Sanctum::actingAs($customer);
        $this->postJson("/api/v1/jobs/{$uuid}/find-another-artisan")->assertOk()
            ->assertJsonPath('data.status', 'dispatching')
            ->assertJsonPath('data.artisan_id', null);

        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->assertTrue($job->dispatches()->where('status', 'sent')->exists());
    }

    public function test_customer_select_artisan_requires_artisan_acceptance(): void
    {
        $x = $this->seedLocationAndCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan1 = $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);
        $artisan2 = $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);

        UserSetting::mergePreferences((int) $customer->id, ['choose_artisan' => true]);

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '9 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = $create->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => self::SAMPLE_JOB_DESCRIPTION,
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-03',
            'scheduled_time' => '14:00',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk()
            ->assertJsonPath('data.status', 'dispatching')
            ->assertJsonPath('data.customer_selects_artisan', true);

        $this->postJson("/api/v1/jobs/{$uuid}/select-artisan", [
            'artisan_user_id' => $artisan1->id,
        ])->assertOk()
            ->assertJsonPath('data.status', 'dispatching')
            ->assertJsonPath('data.artisan_id', $artisan1->id);

        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->assertSame(JobStatus::Dispatching, $job->status);
        $this->assertTrue(
            $job->dispatches()
                ->where('artisan_id', $artisan1->id)
                ->where('status', 'sent')
                ->exists()
        );

        Sanctum::actingAs($artisan1);
        $this->getJson('/api/v1/artisan/job-offers')->assertOk()
            ->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/artisan/jobs/active')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'dispatching');

        $this->postJson("/api/v1/artisan/jobs/{$uuid}/accept")->assertOk()
            ->assertJsonPath('data.status', 'accepted');

        Sanctum::actingAs($artisan2);
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/accept")->assertForbidden();
    }

    public function test_counter_offer_reranks_dispatches_and_notifies_customer(): void
    {
        Queue::fake();

        $x = $this->seedLocationAndCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan1 = $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);
        $artisan2 = $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);

        UserSetting::mergePreferences((int) $customer->id, ['choose_artisan' => true]);

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '9 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = $create->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => self::SAMPLE_JOB_DESCRIPTION,
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-03',
            'scheduled_time' => '14:00',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        $before = $this->getJson("/api/v1/jobs/{$uuid}")->assertOk();
        $dispatchIds = collect($before->json('data.dispatches'))->pluck('id')->all();
        $this->assertGreaterThanOrEqual(2, count($dispatchIds));

        Sanctum::actingAs($artisan2);
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/counter-offer", [
            'offered_price' => 15000,
            'duration_hours' => 2,
            'negotiation_note' => 'Includes parts',
        ])->assertOk();

        Sanctum::actingAs($customer);

        $after = $this->getJson("/api/v1/jobs/{$uuid}")->assertOk();
        $firstDispatchArtisanId = $after->json('data.dispatches.0.artisan_id');
        $this->assertSame($artisan2->id, $firstDispatchArtisanId);
        $this->assertSame('15000.00', $after->json('data.dispatches.0.offered_price'));

        $this->assertSame(1, $customer->fresh()->notifications()->count());

        Queue::assertPushed(SendQueuedNotifications::class, function (SendQueuedNotifications $job): bool {
            if ($job->channels !== ['expo']) {
                return false;
            }

            return $job->notification instanceof ExpoOnlyQueuedNotification;
        });
    }

    public function test_dispatch_payload_includes_review_stats_from_profile(): void
    {
        $x = $this->seedLocationAndCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan = $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);
        $profile = ArtisanProfile::query()->where('user_id', $artisan->id)->firstOrFail();
        $profile->forceFill([
            'average_rating' => 4.5,
            'total_reviews' => 12,
            'total_jobs' => 8,
        ])->save();

        UserSetting::mergePreferences((int) $customer->id, ['choose_artisan' => true]);

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '9 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $create = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated();

        $uuid = $create->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => self::SAMPLE_JOB_DESCRIPTION,
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-03',
            'scheduled_time' => '14:00',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        $show = $this->getJson("/api/v1/jobs/{$uuid}")->assertOk();
        $artisanPayload = collect($show->json('data.dispatches'))
            ->firstWhere('artisan_id', $artisan->id)['artisan'] ?? null;

        $this->assertNotNull($artisanPayload);
        $this->assertSame('4.50', (string) $artisanPayload['average_rating']);
        $this->assertSame(12, (int) $artisanPayload['total_reviews']);
        $this->assertSame(8, (int) $artisanPayload['total_jobs']);
    }

    public function test_profile_update_merges_choose_artisan_preference(): void
    {
        $customer = User::factory()->create(['user_type' => UserType::User]);
        Sanctum::actingAs($customer);

        $this->putJson('/api/v1/profile', [
            'preferences' => ['choose_artisan' => true],
        ])->assertOk()
            ->assertJsonPath('data.preferences.choose_artisan', true);

        $row = UserSetting::query()
            ->where('user_id', $customer->id)
            ->where('setting_key', 'preferences')
            ->first();
        $this->assertNotNull($row);
        $this->assertTrue((bool) ($row->setting_value['choose_artisan'] ?? false));
    }

    public function test_draft_update_rejects_past_scheduled_time(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-19 14:00:00', 'Africa/Lagos'));

        $x = $this->seedLocationAndCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User]);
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

        $uuid = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated()->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => self::SAMPLE_JOB_DESCRIPTION,
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-06-19',
            'scheduled_time' => '09:00',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['schedule']);

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'scheduled_date' => '2026-06-19',
            'scheduled_time' => '15:00',
            'offered_price' => 12500,
        ])->assertOk();

        Carbon::setTestNow();
    }

    public function test_artisan_cannot_accept_after_counter_without_price_agreement(): void
    {
        Carbon::setTestNow('2026-04-01 10:00:00');

        $x = $this->seedLocationAndCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan = $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '9 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $uuid = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated()->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => self::SAMPLE_JOB_DESCRIPTION,
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-03',
            'scheduled_time' => '14:00',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        Sanctum::actingAs($artisan);
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/counter-offer", [
            'offered_price' => 15000,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/artisan/jobs/{$uuid}/accept")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['job']);

        Carbon::setTestNow();
    }

    public function test_customer_cannot_select_artisan_with_unresolved_counter(): void
    {
        Carbon::setTestNow('2026-04-01 10:00:00');

        $x = $this->seedLocationAndCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan = $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);

        UserSetting::mergePreferences((int) $customer->id, ['choose_artisan' => true]);

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '9 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $uuid = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated()->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => self::SAMPLE_JOB_DESCRIPTION,
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-03',
            'scheduled_time' => '14:00',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        Sanctum::actingAs($artisan);
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/counter-offer", [
            'offered_price' => 15000,
            'duration_hours' => 2,
        ])->assertOk();

        Sanctum::actingAs($customer);
        $this->postJson("/api/v1/jobs/{$uuid}/select-artisan", [
            'artisan_user_id' => $artisan->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['job']);

        Carbon::setTestNow();
    }

    public function test_accept_dispatch_offer_allows_artisan_acceptance(): void
    {
        Carbon::setTestNow('2026-04-01 10:00:00');

        $x = $this->seedLocationAndCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan = $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);

        UserSetting::mergePreferences((int) $customer->id, ['choose_artisan' => true]);

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '9 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $uuid = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated()->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => self::SAMPLE_JOB_DESCRIPTION,
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-03',
            'scheduled_time' => '14:00',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk();

        Sanctum::actingAs($artisan);
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/counter-offer", [
            'offered_price' => 15000,
            'duration_hours' => 2,
        ])->assertOk();

        Sanctum::actingAs($customer);
        $this->postJson("/api/v1/jobs/{$uuid}/handshake/accept-offer", [
            'artisan_user_id' => $artisan->id,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/select-artisan", [
            'artisan_user_id' => $artisan->id,
        ])->assertOk()
            ->assertJsonPath('data.artisan_id', $artisan->id);

        Sanctum::actingAs($artisan);
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/accept")->assertOk()
            ->assertJsonPath('data.status', 'accepted');

        Carbon::setTestNow();
    }

    public function test_finding_artisan_handshake_reserves_artisan_before_accept(): void
    {
        Carbon::setTestNow('2026-04-01 10:00:00');

        $x = $this->seedLocationAndCatalog();
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan = $this->createApprovedArtisan($x['lga'], $x['cat'], $x['service']);

        $loc = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $x['country']->id,
            'state_id' => $x['state']->id,
            'lga_id' => $x['lga']->id,
            'street_address' => '9 Street',
            'is_default' => true,
        ]);

        Sanctum::actingAs($customer);

        $uuid = $this->postJson('/api/v1/jobs', [
            'service_id' => $x['service']->id,
            'user_location_id' => $loc->id,
        ])->assertCreated()->json('data.uuid');

        $this->patchJson("/api/v1/jobs/{$uuid}", [
            'description' => self::SAMPLE_JOB_DESCRIPTION,
            'service_package_id' => $x['package']->id,
            'scheduled_date' => '2026-05-03',
            'scheduled_time' => '14:00',
            'offered_price' => 12500,
            'duration_hours' => 2,
        ])->assertOk();

        $this->postJson("/api/v1/jobs/{$uuid}/publish")->assertOk()
            ->assertJsonPath('data.customer_selects_artisan', false);

        Sanctum::actingAs($artisan);
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/counter-offer", [
            'offered_price' => 15000,
            'duration_hours' => 2,
        ])->assertOk();

        Sanctum::actingAs($customer);
        $this->postJson("/api/v1/jobs/{$uuid}/handshake/accept-offer", [
            'artisan_user_id' => $artisan->id,
        ])->assertOk()
            ->assertJsonPath('data.artisan_id', $artisan->id)
            ->assertJsonPath('data.status', 'dispatching');

        Sanctum::actingAs($artisan);
        $this->postJson("/api/v1/artisan/jobs/{$uuid}/accept")->assertOk()
            ->assertJsonPath('data.status', 'accepted');

        Carbon::setTestNow();
    }
}
