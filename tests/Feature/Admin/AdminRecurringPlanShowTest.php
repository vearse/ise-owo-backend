<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\RecurringPlanStatus;
use App\Enums\UserType;
use App\Models\Admin;
use App\Models\Country;
use App\Models\Job;
use App\Models\Lga;
use App\Models\RecurringPlan;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use App\Models\UserLocation;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AdminRecurringPlanShowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    #[Test]
    public function super_admin_can_view_recurring_plan_show_page(): void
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
            'name' => 'Cleaning', 'slug' => 'cleaning-admin-show', 'is_active' => true, 'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Deep cleaning',
            'slug' => 'deep-cleaning-admin-show',
            'price' => 5000,
            'avg_hours' => 3,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan = User::factory()->create(['user_type' => UserType::Artisan]);

        $location = UserLocation::query()->create([
            'user_id' => $customer->id,
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'label' => 'Home',
            'street_address' => '12 Demo Street',
            'is_default' => true,
        ]);

        $originalJob = Job::query()->create([
            'title' => 'Deep cleaning',
            'customer_id' => $customer->id,
            'artisan_id' => $artisan->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'user_location_id' => $location->id,
            'street_address' => '12 Demo Street',
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Completed,
            'completed_at' => now(),
            'agreed_price' => 5000,
            'offered_price' => 5000,
            'scheduled_date' => now()->toDateString(),
            'scheduled_time' => '09:00',
            'price_type' => 'fixed',
        ]);

        $plan = RecurringPlan::query()->create([
            'customer_id' => $customer->id,
            'original_job_id' => $originalJob->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'preferred_artisan_id' => $artisan->id,
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'user_location_id' => $location->id,
            'street_address' => '12 Demo Street',
            'agreed_price' => 5000,
            'frequency' => 'weekly',
            'days_of_week' => [1],
            'preferred_time' => '09:00:00',
            'remind_before_days' => 1,
            'billing_frequency' => 'per_occurrence',
            'allow_artisan_replacement' => true,
            'status' => RecurringPlanStatus::PendingArtisan,
            'anchor_date' => now()->toDateString(),
            'next_occurrence_date' => now()->addWeek()->toDateString(),
        ]);

        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.collections.recurring.show', $plan->uuid))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Collections/RecurringPlans/Show')
                ->has('plan')
                ->where('plan.uuid', $plan->uuid)
                ->where('plan.location.state', 'Lagos')
                ->where('plan.location.lga', 'Ikeja'));
    }
}
