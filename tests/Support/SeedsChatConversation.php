<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\UserType;
use App\Models\ArtisanAvailability;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Conversation;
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
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

trait SeedsChatConversation
{
    /**
     * @return array{customer: User, artisan: User, job: Job, conversation: Conversation}
     */
    protected function seedAcceptedJobWithConversation(): array
    {
        /** @var TestCase $this */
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
            'slug' => 'plumbing-chat-test',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Toilet repair',
            'slug' => 'toilet-repair-chat',
            'price' => 6250,
            'avg_hours' => 2,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        ServicePackage::query()->create([
            'service_id' => $service->id,
            'name' => 'Standard',
            'price' => 12500,
            'estimated_hours' => 2,
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $customer = User::factory()->create(['user_type' => UserType::User]);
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

        foreach (range(0, 6) as $dow) {
            ArtisanAvailability::query()->create([
                'artisan_profile_id' => $profile->id,
                'day_of_week' => $dow,
                'start_time' => '09:00:00',
                'end_time' => '17:00:00',
                'is_available' => true,
            ]);
        }

        UserLocation::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'street_address' => '12 Balogun Street',
            'is_default' => true,
        ]);

        $job = Job::query()->create([
            'customer_id' => $customer->id,
            'artisan_id' => $artisan->id,
            'service_category_id' => $cat->id,
            'service_id' => $service->id,
            'title' => 'Fix toilet',
            'description' => 'Leaking base',
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'street_address' => '12 Balogun Street',
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Dispatching,
            'offered_price' => 12500,
        ]);

        JobDispatch::query()->create([
            'job_id' => $job->id,
            'artisan_id' => $artisan->id,
            'status' => 'sent',
            'offered_price' => 12500,
        ]);

        Sanctum::actingAs($artisan);
        $this->postJson("/api/v1/artisan/jobs/{$job->uuid}/accept")->assertOk();

        $conversation = Conversation::query()->where('job_id', $job->id)->firstOrFail();
        $job->refresh();

        return compact('customer', 'artisan', 'job', 'conversation');
    }
}
