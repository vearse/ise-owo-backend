<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\RecurringOccurrenceStatus;
use App\Enums\RecurringPlanStatus;
use App\Enums\UserType;
use App\Models\Admin;
use App\Models\Country;
use App\Models\Job;
use App\Models\Lga;
use App\Models\RecurringOccurrence;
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

final class AdminRecurringPlanCancellationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    /**
     * @return array{plan: RecurringPlan, spawnedJob: Job}
     */
    private function activePlanWithSpawnedJob(): array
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
            'name' => 'Cleaning', 'slug' => 'cleaning-admin-recurring', 'is_active' => true, 'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Deep cleaning',
            'slug' => 'deep-cleaning-admin-recurring',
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
            'status' => RecurringPlanStatus::Active,
            'anchor_date' => now()->toDateString(),
            'next_occurrence_date' => now()->addDay()->toDateString(),
        ]);

        $spawnedJob = Job::query()->create([
            'title' => 'Recurring deep cleaning',
            'customer_id' => $customer->id,
            'artisan_id' => $artisan->id,
            'recurring_plan_id' => $plan->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'user_location_id' => $location->id,
            'street_address' => '12 Demo Street',
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::Accepted,
            'agreed_price' => 5000,
            'offered_price' => 5000,
            'scheduled_date' => now()->addDay()->toDateString(),
            'scheduled_time' => '09:00',
            'price_type' => 'fixed',
        ]);

        RecurringOccurrence::query()->create([
            'recurring_plan_id' => $plan->id,
            'job_id' => $spawnedJob->id,
            'status' => RecurringOccurrenceStatus::Confirmed,
            'scheduled_for' => now()->addDay()->toDateString(),
        ]);

        return ['plan' => $plan, 'spawnedJob' => $spawnedJob];
    }

    #[Test]
    public function super_admin_can_cancel_active_recurring_plan_and_spawned_job(): void
    {
        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();
        ['plan' => $plan, 'spawnedJob' => $spawnedJob] = $this->activePlanWithSpawnedJob();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.collections.recurring.cancel', $plan->uuid), [
                'note' => 'Ops cancellation test',
            ])
            ->assertRedirect(route('admin.collections.recurring.show', $plan->uuid));

        $plan->refresh();
        $spawnedJob->refresh();

        $this->assertSame(RecurringPlanStatus::Cancelled, $plan->status);
        $this->assertSame(JobStatus::Cancelled, $spawnedJob->status);
        $this->assertNotNull($spawnedJob->cancellation);
    }

    #[Test]
    public function admin_without_override_cannot_cancel_recurring_plan(): void
    {
        $viewer = Admin::query()->create([
            'name' => 'Viewer',
            'email' => 'viewer@iseowoapp.com',
            'password' => bcrypt('Secret123'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $viewer->assignRole('support_admin');

        ['plan' => $plan] = $this->activePlanWithSpawnedJob();

        $this->actingAs($viewer, 'admin')
            ->post(route('admin.collections.recurring.cancel', $plan->uuid))
            ->assertForbidden();
    }
}
