<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Country;
use App\Models\Lga;
use App\Models\State;
use App\Models\User;
use App\Models\UserLocation;
use App\Notifications\AddressVerificationNeedsReviewNotification;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AdminAddressVerificationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function createVerificationAdmin(): Admin
    {
        $admin = Admin::query()->create([
            'name' => 'Address Verifier',
            'email' => 'address-verifier@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('verification_admin');

        return $admin;
    }

    private function createUserLocation(): UserLocation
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

        $user = User::factory()->create();

        return UserLocation::query()->create([
            'user_id' => $user->id,
            'label' => 'Home',
            'country_id' => $country->id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'street_address' => '12 Allen Avenue',
            'is_default' => true,
            'address_verified' => false,
            'address_verification_status' => 'not_started',
        ]);
    }

    #[Test]
    public function yes_decision_marks_location_verified_and_auto_generates_note(): void
    {
        $admin = $this->createVerificationAdmin();
        $location = $this->createUserLocation();

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.verification.addresses.verify', $location), [
                'decision' => true,
                'note' => null,
            ])
            ->assertRedirect();

        $fresh = $location->fresh();
        $this->assertTrue((bool) $fresh?->address_verified);
        $this->assertSame('verified', $fresh?->address_verification_status);
        $this->assertNotNull($fresh?->address_manual_verification_note);
        $this->assertStringContainsString('YES', (string) $fresh?->address_manual_verification_note);
    }

    #[Test]
    public function no_decision_keeps_unverified_and_adds_auto_note(): void
    {
        $admin = $this->createVerificationAdmin();
        $location = $this->createUserLocation();

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.verification.addresses.verify', $location), [
                'decision' => false,
                'note' => 'Customer should update saved address details.',
            ])
            ->assertRedirect();

        $fresh = $location->fresh();
        $this->assertFalse((bool) $fresh?->address_verified);
        $this->assertSame('need_review', $fresh?->address_verification_status);
        $this->assertNotNull($fresh?->address_manual_verification_note);
        $this->assertStringContainsString('NO', (string) $fresh?->address_manual_verification_note);
        $this->assertStringContainsString('Customer should update saved address details.', (string) $fresh?->address_manual_verification_note);
        $this->assertDatabaseHas('notifications', [
            'type' => AddressVerificationNeedsReviewNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => $location->user_id,
        ]);
    }

    #[Test]
    public function verified_tab_lists_verified_addresses_with_manual_note(): void
    {
        $admin = $this->createVerificationAdmin();
        $location = $this->createUserLocation();

        $location->forceFill([
            'address_verified' => true,
            'address_verification_status' => 'verified',
            'address_verified_at' => now(),
            'address_manual_verified_at' => now(),
            'address_manual_verified_by_admin_id' => $admin->id,
            'address_manual_verification_note' => '[auto] Address marked correct (YES) by admin',
        ])->save();

        $this->actingAs($admin, 'admin');

        $response = $this->get(route('admin.verification.addresses.index', ['tab' => 'verified']));
        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/Verifications/AddressVerification')
            ->where('activeTab', 'verified')
            ->has('locationsPaginator.data', 1)
            ->where('locationsPaginator.data.0.id', $location->id)
            ->where('locationsPaginator.data.0.manual_note', '[auto] Address marked correct (YES) by admin')
        );
    }
}

