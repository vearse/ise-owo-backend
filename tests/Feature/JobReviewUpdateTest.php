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

class JobReviewUpdateTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{customer: User, job: Job, review: JobReview} */
    private function seedCompletedJobWithReview(): array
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
            'slug' => 'plumbing-review-update',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $service = Service::query()->create([
            'service_category_id' => $category->id,
            'name' => 'Toilet repair',
            'slug' => 'toilet-repair-update',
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
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'customer_id' => $customer->id,
            'artisan_id' => $artisanUser->id,
            'service_id' => $service->id,
            'service_category_id' => $category->id,
            'title' => 'Toilet repair',
            'status' => 'completed',
            'publication_status' => 'published',
            'description' => 'Completed toilet repair job for review update test.',
        ]);

        $review = JobReview::query()->create([
            'job_id' => $job->id,
            'customer_id' => $customer->id,
            'artisan_profile_id' => $profile->id,
            'artisan_service_id' => $artisanService->id,
            'service_id' => $service->id,
            'service_category_id' => $category->id,
            'rating' => 4,
            'comment' => 'Good work',
            'is_published' => true,
        ]);

        return compact('customer', 'job', 'review');
    }

    public function test_customer_can_update_review_within_three_days(): void
    {
        ['customer' => $customer, 'job' => $job] = $this->seedCompletedJobWithReview();

        Sanctum::actingAs($customer);

        $this->patchJson("/api/v1/jobs/{$job->uuid}/review", [
            'rating' => 5,
            'comment' => 'Excellent work',
        ])
            ->assertOk()
            ->assertJsonPath('data.review.rating', 5)
            ->assertJsonPath('data.review.comment', 'Excellent work')
            ->assertJsonPath('data.review.can_edit', true);

        $this->assertDatabaseHas('job_reviews', [
            'job_id' => $job->id,
            'rating' => 5,
            'comment' => 'Excellent work',
        ]);
    }

    public function test_customer_cannot_update_review_after_three_days(): void
    {
        ['customer' => $customer, 'job' => $job, 'review' => $review] = $this->seedCompletedJobWithReview();
        $review->forceFill(['created_at' => now()->subDays(4)])->save();

        Sanctum::actingAs($customer);

        $this->patchJson("/api/v1/jobs/{$job->uuid}/review", [
            'rating' => 2,
            'comment' => 'Changed my mind',
        ])->assertForbidden();

        $this->assertDatabaseHas('job_reviews', [
            'job_id' => $job->id,
            'rating' => 4,
            'comment' => 'Good work',
        ]);
    }
}
