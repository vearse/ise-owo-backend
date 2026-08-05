<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountDeletionCancellationReason;
use App\Enums\AccountDeletionReason;
use App\Enums\AccountDeletionRequestStatus;
use App\Enums\JobEscrowStatus;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use App\Enums\UserType;
use App\Mail\AccountDeletionCancelledUser;
use App\Mail\AccountDeletionRequestedUser;
use App\Mail\AccountDeletionRequestSubmitted;
use App\Models\AccountDeletionRequest;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Models\Job;
use App\Models\JobPayment;
use App\Models\Lga;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AccountDeletionApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RolesAndPermissionsSeeder::class);
        config(['payments.fees_free_until' => '2000-01-01']);
        \App\Models\AppSetting::putString(\App\Models\AppSetting::KEY_FEES_FREE_UNTIL, '2000-01-01');
    }

    #[Test]
    public function authenticated_user_can_submit_deletion_request(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'user_type' => UserType::User,
            'phone' => '+2348011111111',
            'email' => 'deleteme@example.com',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/account/deletion-request', [
            'reason' => AccountDeletionReason::PrivacyConcerns->value,
            'comments' => 'Please remove my data.',
            'confirm' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.pending', true)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.processing_days', 30)
            ->assertJsonPath('data.can_cancel', true);

        $this->assertDatabaseHas('account_deletion_requests', [
            'user_id' => $user->id,
            'phone' => '+2348011111111',
            'email' => 'deleteme@example.com',
            'reason' => AccountDeletionReason::PrivacyConcerns->value,
            'status' => AccountDeletionRequestStatus::Pending->value,
        ]);

        $row = AccountDeletionRequest::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertNotNull($row->scheduled_deletion_at);

        Mail::assertSent(AccountDeletionRequestSubmitted::class);
        Mail::assertSent(AccountDeletionRequestedUser::class);
    }

    #[Test]
    public function authenticated_user_can_fetch_pending_deletion_status(): void
    {
        $user = User::factory()->create([
            'user_type' => UserType::User,
            'phone' => '+2348044444444',
            'email' => 'pending@example.com',
        ]);

        AccountDeletionRequest::query()->create([
            'user_id' => $user->id,
            'phone' => $user->phone,
            'email' => $user->email,
            'reason' => AccountDeletionReason::Other,
            'status' => AccountDeletionRequestStatus::Pending,
            'ip_address' => '127.0.0.1',
            'scheduled_deletion_at' => now()->addDays(20),
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/account/deletion-request')
            ->assertOk()
            ->assertJsonPath('data.pending', true)
            ->assertJsonPath('data.days_remaining', 20)
            ->assertJsonPath('data.can_cancel', true);
    }

    #[Test]
    public function authenticated_user_can_cancel_pending_deletion_request(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'user_type' => UserType::User,
            'phone' => '+2348055555555',
            'email' => 'cancel@example.com',
        ]);

        AccountDeletionRequest::query()->create([
            'user_id' => $user->id,
            'phone' => $user->phone,
            'email' => $user->email,
            'reason' => AccountDeletionReason::Other,
            'status' => AccountDeletionRequestStatus::Pending,
            'ip_address' => '127.0.0.1',
            'scheduled_deletion_at' => now()->addDays(15),
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/account/deletion-request/cancel', [
            'cancellation_reason' => AccountDeletionCancellationReason::ChangedMind->value,
        ])
            ->assertOk()
            ->assertJsonPath('data.pending', false);

        $this->assertDatabaseHas('account_deletion_requests', [
            'user_id' => $user->id,
            'status' => AccountDeletionRequestStatus::Cancelled->value,
            'cancellation_reason' => AccountDeletionCancellationReason::ChangedMind->value,
        ]);

        Mail::assertSent(AccountDeletionCancelledUser::class);
    }

    #[Test]
    public function cancel_pending_deletion_requires_cancellation_reason(): void
    {
        $user = User::factory()->create([
            'user_type' => UserType::User,
            'phone' => '+2348066666666',
        ]);

        AccountDeletionRequest::query()->create([
            'user_id' => $user->id,
            'phone' => $user->phone,
            'reason' => AccountDeletionReason::Other,
            'status' => AccountDeletionRequestStatus::Pending,
            'ip_address' => '127.0.0.1',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/account/deletion-request/cancel', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cancellation_reason']);
    }

    #[Test]
    public function deletion_reasons_include_cancellation_reasons(): void
    {
        $user = User::factory()->create(['user_type' => UserType::User]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/account/deletion-reasons')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'reasons',
                    'cancellation_reasons',
                    'processing_days',
                ],
            ])
            ->assertJsonPath('data.cancellation_reasons.0.value', AccountDeletionCancellationReason::ChangedMind->value);
    }

    #[Test]
    public function duplicate_pending_deletion_request_is_rejected(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'user_type' => UserType::User,
            'phone' => '+2348022222222',
        ]);

        AccountDeletionRequest::query()->create([
            'user_id' => $user->id,
            'phone' => $user->phone,
            'reason' => AccountDeletionReason::Other,
            'status' => AccountDeletionRequestStatus::Pending,
            'ip_address' => '127.0.0.1',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/account/deletion-request', [
            'reason' => AccountDeletionReason::NoLongerNeed->value,
            'confirm' => true,
        ])->assertStatus(422);

        $this->assertDatabaseCount('account_deletion_requests', 1);
        Mail::assertNothingSent();
    }

    #[Test]
    public function admin_can_process_deletion_request_and_soft_delete_user(): void
    {
        $user = User::factory()->create([
            'user_type' => UserType::User,
            'phone' => '+2348033333333',
            'email' => 'gone@example.com',
            'username' => 'goneuser',
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $request = AccountDeletionRequest::query()->create([
            'user_id' => $user->id,
            'phone' => $user->phone,
            'email' => $user->email,
            'reason' => AccountDeletionReason::DuplicateAccount,
            'status' => AccountDeletionRequestStatus::Pending,
            'ip_address' => '127.0.0.1',
        ]);

        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.support.deletion-requests.process', $request->id))
            ->assertRedirect(route('admin.support.deletion-requests.show', $request->id));

        $request->refresh();
        $this->assertSame(AccountDeletionRequestStatus::Processed, $request->status);
        $this->assertNotNull($request->processed_at);
        $this->assertSame($admin->id, $request->processed_by_admin_id);

        $this->assertSoftDeleted('users', ['id' => $user->id]);

        $deleted = User::withTrashed()->findOrFail($user->id);
        $this->assertStringStartsWith('deleted_', (string) $deleted->phone);
        $this->assertStringContainsString('@deleted.iseowo.local', (string) $deleted->email);
        $this->assertNull($deleted->username);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
        ]);

        // Old token must no longer authenticate
        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    #[Test]
    public function admin_deletion_requests_index_renders(): void
    {
        $admin = Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->get('/admin/support/deletion-requests')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Support/DeletionRequests/Index')
                ->has('requestsPaginator'));
    }

    #[Test]
    public function cash_capture_succeeds_without_pin(): void
    {
        [$customer, $job] = $this->seedInProgressJob(customerPin: null);

        Sanctum::actingAs($customer);

        $this->postJson("/api/v1/jobs/{$job->uuid}/payment/capture", [
            'final_price_ngn' => 10000,
            'payment_method' => 'cash',
            'idempotency_key' => 'capture:cash:no-pin',
        ])
            ->assertOk();

        $this->assertSame(JobStatus::Completed, $job->fresh()->status);
    }

    #[Test]
    public function wallet_capture_requires_pin_when_user_has_no_pin(): void
    {
        [$customer, $job] = $this->seedInProgressJob(customerPin: null);

        Sanctum::actingAs($customer);

        $this->postJson("/api/v1/jobs/{$job->uuid}/payment/capture", [
            'final_price_ngn' => 10000,
            'payment_method' => 'wallet',
            'idempotency_key' => 'capture:wallet:no-pin',
        ])
            ->assertStatus(422)
            ->assertJsonPath('errors.pin.0', 'pin_required');

        $this->assertSame(JobStatus::InProgress, $job->fresh()->status);
    }

    /**
     * @return array{0: User, 1: Job}
     */
    private function seedInProgressJob(?string $customerPin): array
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
            'name' => 'Plumbing', 'slug' => 'plumbing-deletion-cash', 'is_active' => true, 'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Pipe repair',
            'slug' => 'pipe-repair-deletion-cash',
            'price' => 10000,
            'avg_hours' => 2,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $artisan = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $artisan->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'base_lga_id' => $lga->id,
            'base_state_id' => $state->id,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $service->id,
            'service_category_id' => $cat->id,
            'status' => 'active',
        ]);

        $customerAttrs = [
            'user_type' => UserType::User,
            'free_booking_fees_used' => 2,
            'require_pin_for_sensitive_actions' => true,
        ];
        if ($customerPin !== null) {
            $customerAttrs['pin_hash'] = $customerPin;
        }

        $customer = User::factory()->create($customerAttrs);

        $job = Job::query()->create([
            'uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'artisan_id' => $artisan->id,
            'service_category_id' => $cat->id,
            'service_id' => $service->id,
            'title' => 'Complete job',
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'street_address' => '1 Test St',
            'scheduled_date' => now()->toDateString(),
            'scheduled_time' => '09:00:00',
            'scheduled_at' => now(),
            'publication_status' => JobPublicationStatus::Published,
            'status' => JobStatus::InProgress,
            'agreed_price' => 10000,
        ]);

        JobPayment::query()->create([
            'job_id' => $job->id,
            'escrow_status' => JobEscrowStatus::DepositHeld,
            'booking_fee_kobo' => 30_000,
            'deposit_held_kobo' => 30_000,
        ]);

        return [$customer, $job];
    }
}
