<?php

namespace Tests\Feature;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\Country;
use App\Models\Job;
use App\Models\JobReview;
use App\Models\Lga;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServicePackage;
use App\Models\State;
use App\Models\UserLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ArtisanTierAutoRecalculationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_job_review_saved_triggers_automatic_tier_sync(): void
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

        $category = ServiceCategory::query()->create([
            'name' => 'Plumbing',
            'slug' => 'plumbing-tier-auto-'.uniqid(),
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $category->id,
            'name' => 'Toilet repair',
            'slug' => 'toilet-repair-tier-auto-'.uniqid(),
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

        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan = User::factory()->create(['user_type' => UserType::Artisan]);

        // Meets Trusted thresholds by jobs (25) and rating will be raised by the review to 5.
        $artisanProfile = ArtisanProfile::query()->create([
            'user_id' => $artisan->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'base_state_id' => $state->id,
            'base_lga_id' => $lga->id,
            'total_jobs' => 25,
            'average_rating' => 0.0,
            // tier defaults to 'starter' in schema; observer should upgrade to 'trusted'.
        ]);

        $location = UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'street_address' => '10 Allen Ave',
            'is_default' => true,
            'address_verified' => false,
            'address_verification_status' => 'not_started',
        ]);

        $job = Job::query()->create([
            'customer_id' => $customer->id,
            'artisan_id' => $artisan->id,
            'service_category_id' => $category->id,
            'service_id' => $service->id,
            'service_package_id' => $package->id,
            'title' => 'Pipe fix',
            'description' => 'Leak in kitchen',
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'street_address' => '10 Allen Ave',
            'user_location_id' => $location->id,
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Completed,
            'offered_price' => 8000,
            'agreed_price' => 8000,
        ]);

        Sanctum::actingAs($customer);

        JobReview::query()->create([
            'job_id' => $job->id,
            'customer_id' => $customer->id,
            'artisan_profile_id' => $artisanProfile->id,
            'artisan_service_id' => null,
            'service_id' => $service->id,
            'service_category_id' => $category->id,
            'rating' => 5,
            'comment' => 'Great work',
            'is_published' => true,
        ]);

        $artisanProfile->refresh();
        $this->assertSame('trusted', $artisanProfile->tier);
        $this->assertSame(1, (int) $artisanProfile->total_reviews);
        $this->assertSame(5.00, (float) $artisanProfile->average_rating);
    }
}

