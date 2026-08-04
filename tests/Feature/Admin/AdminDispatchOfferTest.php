<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\JobDispatchStatus;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\UserType;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Models\Job;
use App\Models\JobDispatch;
use App\Models\Lga;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use App\Services\Admin\JobManualDispatchService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AdminDispatchOfferTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    #[Test]
    public function admin_send_offer_creates_dispatch_row_without_assigning_job(): void
    {
        ['job' => $job, 'artisan' => $artisan] = $this->seedJobWithArtisan();

        $admin = $this->dispatchAdmin();

        app(JobManualDispatchService::class)->sendOfferToArtisan($job, $artisan, $admin);

        $job->refresh();
        $this->assertNull($job->artisan_id);
        $this->assertSame(JobStatus::Dispatching, $job->status);
        $this->assertTrue(
            JobDispatch::query()
                ->where('job_id', $job->id)
                ->where('artisan_id', $artisan->id)
                ->where('status', JobDispatchStatus::Sent)
                ->exists()
        );
    }

    #[Test]
    public function admin_can_offer_artisan_from_another_state_when_filtering_all_states(): void
    {
        ['job' => $job, 'artisan' => $lagosArtisan, 'state' => $lagos] = $this->seedJobWithArtisan();

        $otherState = State::query()->create([
            'country_id' => $lagos->country_id,
            'name' => 'Abuja',
            'code' => 'AB',
            'is_active' => true,
        ]);
        $otherLga = Lga::query()->create([
            'state_id' => $otherState->id,
            'name' => 'Garki',
            'is_active' => true,
        ]);
        $otherUser = User::factory()->create(['user_type' => UserType::Artisan, 'name' => 'Abuja Artisan']);
        $otherProfile = ArtisanProfile::query()->create([
            'user_id' => $otherUser->id,
            'profile_status' => 'approved',
            'base_state_id' => $otherState->id,
            'base_lga_id' => $otherLga->id,
            'is_available' => true,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $otherProfile->id,
            'service_id' => $job->service_id,
            'service_category_id' => $job->service_category_id,
            'status' => 'active',
            'is_hidden_from_customers' => false,
            'is_primary' => true,
        ]);

        $service = app(JobManualDispatchService::class);

        $lagosOnly = $service->candidatesForJob($job, $lagos->id)->pluck('user_id')->all();
        $this->assertContains($lagosArtisan->id, $lagosOnly);
        $this->assertNotContains($otherUser->id, $lagosOnly);

        $allStates = $service->candidatesForJob($job, 0)->pluck('user_id')->all();
        $this->assertContains($lagosArtisan->id, $allStates);
        $this->assertContains($otherUser->id, $allStates);
    }

    #[Test]
    public function admin_assign_route_sends_offer_via_http(): void
    {
        ['job' => $job, 'artisan' => $artisan] = $this->seedJobWithArtisan();
        $admin = $this->dispatchAdmin();

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.jobs.assign', $job), ['artisan_user_id' => $artisan->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        $job->refresh();
        $this->assertNull($job->artisan_id);
        $this->assertSame(JobStatus::Dispatching, $job->status);
    }

    #[Test]
    public function admin_accept_route_assigns_artisan(): void
    {
        ['job' => $job, 'artisan' => $artisan] = $this->seedJobWithArtisan();
        $admin = $this->dispatchAdmin();

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.jobs.accept-artisan', $job), ['artisan_user_id' => $artisan->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        $job->refresh();
        $this->assertSame($artisan->id, $job->artisan_id);
        $this->assertSame(JobStatus::Accepted, $job->status);
        $this->assertTrue(
            JobDispatch::query()
                ->where('job_id', $job->id)
                ->where('artisan_id', $artisan->id)
                ->where('status', JobDispatchStatus::Accepted)
                ->exists()
        );
    }

    /**
     * @return array{job: Job, artisan: User, state: State}
     */
    private function seedJobWithArtisan(): array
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
            'slug' => 'plumb-dispatch-'.uniqid(),
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $category->id,
            'name' => 'Fix tap',
            'slug' => 'fix-tap-'.uniqid(),
            'price' => 5000,
            'avg_hours' => 1,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $customer = User::factory()->create(['user_type' => UserType::User]);
        $artisan = User::factory()->create(['user_type' => UserType::Artisan, 'name' => 'Lagos Artisan']);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $artisan->id,
            'profile_status' => 'approved',
            'base_lga_id' => $lga->id,
            'base_state_id' => $state->id,
            'is_available' => true,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $service->id,
            'service_category_id' => $category->id,
            'status' => 'active',
            'is_hidden_from_customers' => false,
            'is_primary' => true,
        ]);

        $job = Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'service_category_id' => $category->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'title' => 'Leaking tap',
            'status' => JobStatus::Dispatching,
            'publication_status' => JobPublicationStatus::Published,
            'description' => 'Kitchen tap leaking badly and needs urgent repair today.',
        ]);

        return ['job' => $job, 'artisan' => $artisan, 'state' => $state];
    }

    private function dispatchAdmin(): Admin
    {
        $admin = Admin::query()->create([
            'name' => 'Dispatch Ops',
            'email' => 'dispatch-ops@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('operations_admin');

        return $admin;
    }
}
