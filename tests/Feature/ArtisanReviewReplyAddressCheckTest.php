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
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\UserLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ArtisanReviewReplyAddressCheckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    /**
     * @return array{customer: User, artisan: User, job: Job, review: JobReview, location: UserLocation}
     */
    private function seedJobReviewContext(): array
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
            'slug' => 'plumbing-review-address',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $category->id,
            'name' => 'Pipe fix',
            'slug' => 'pipe-fix-review-address',
            'price' => 8000,
            'avg_hours' => 2,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $package = ServicePackage::query()->create([
            'service_id' => $service->id,
            'name' => 'Basic',
            'price' => 8000,
            'estimated_hours' => 2,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan = User::factory()->create(['user_type' => UserType::Artisan]);
        $artisanProfile = ArtisanProfile::query()->create([
            'user_id' => $artisan->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'base_state_id' => $state->id,
            'base_lga_id' => $lga->id,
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

        $review = JobReview::query()->create([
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

        return compact('customer', 'artisan', 'job', 'review', 'location');
    }

    public function test_reply_yes_marks_location_verified(): void
    {
        $ctx = $this->seedJobReviewContext();
        Sanctum::actingAs($ctx['artisan']);

        $this->postJson("/api/v1/artisan/reviews/{$ctx['review']->id}/reply", [
            'message' => 'Thanks for your feedback.',
            'address_correct' => true,
        ])->assertOk();

        $this->assertDatabaseHas('user_locations', [
            'id' => $ctx['location']->id,
            'address_verified' => true,
            'address_verification_status' => 'verified',
        ]);
    }

    public function test_reply_no_creates_support_ticket_for_customer(): void
    {
        $ctx = $this->seedJobReviewContext();
        Sanctum::actingAs($ctx['artisan']);

        $this->postJson("/api/v1/artisan/reviews/{$ctx['review']->id}/reply", [
            'message' => 'The address led to a different building.',
            'address_correct' => false,
        ])->assertOk();

        $ticket = SupportTicket::query()
            ->where('user_id', $ctx['customer']->id)
            ->where('category', 'address_verification')
            ->latest('id')
            ->first();

        $this->assertNotNull($ticket);
        $this->assertStringContainsString('Address update requested by artisan', $ticket->subject);
        $this->assertStringContainsString('#'.$ctx['job']->id, $ticket->body);
    }
}

