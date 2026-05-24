<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Models\Job;
use App\Models\JobReview;
use App\Models\Lga;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JobReviewFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_reviews_filter_matches_artisan_service_category_when_review_row_lacks_category(): void
    {
        $country = Country::query()->create([
            'name' => 'Nigeria', 'code' => 'NG', 'phone_code' => '+234',
            'currency_code' => 'NGN', 'currency_symbol' => 'N', 'is_active' => true, 'sort_order' => 0,
        ]);
        $state = State::query()->create([
            'country_id' => $country->id, 'name' => 'Lagos', 'code' => 'LA', 'is_active' => true,
        ]);
        $lga = Lga::query()->create(['state_id' => $state->id, 'name' => 'Ikeja', 'is_active' => true]);

        $category = ServiceCategory::query()->create([
            'name' => 'Plumbing',
            'slug' => 'plumbing-review-filter',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $service = Service::query()->create([
            'service_category_id' => $category->id,
            'name' => 'Toilet repair',
            'slug' => 'toilet-repair-filter',
            'price' => 6250,
            'avg_hours' => 2,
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
        $artisanService = ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $service->id,
            'service_category_id' => $category->id,
            'status' => 'active',
        ]);

        $customer = User::factory()->create(['user_type' => UserType::User]);
        $job = Job::query()->create([
            'customer_id' => $customer->id,
            'artisan_id' => $artisanUser->id,
            'service_id' => $service->id,
            'service_category_id' => null,
            'title' => 'Toilet repair',
            'status' => 'completed',
            'publication_status' => 'published',
            'description' => 'Completed toilet repair job for review filter test.',
        ]);

        JobReview::query()->create([
            'job_id' => $job->id,
            'customer_id' => $customer->id,
            'artisan_profile_id' => $profile->id,
            'artisan_service_id' => $artisanService->id,
            'service_id' => $service->id,
            'service_category_id' => null,
            'rating' => 5,
            'comment' => 'Great work',
            'is_published' => true,
        ]);

        Sanctum::actingAs($customer);

        $this->getJson("/api/v1/artisans/{$profile->id}/reviews?service_category_id={$category->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.data');
    }
}
