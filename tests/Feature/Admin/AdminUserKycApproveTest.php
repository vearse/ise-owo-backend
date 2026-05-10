<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\UserType;
use App\Models\Admin;
use App\Models\User;
use App\Models\UserKyc;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

final class AdminUserKycApproveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    #[Test]
    public function verification_admin_can_approve_pending_kyc_and_logs_activity(): void
    {
        $user = User::factory()->create(['user_type' => UserType::User]);
        UserKyc::query()->create([
            'user_id' => $user->id,
            'kyc_status' => 'pending',
            'nin_status' => 'pending',
            'kyc_rejection_reason' => 'old reason',
        ]);

        $admin = Admin::query()->create([
            'name' => 'Verifier',
            'email' => 'kyc-approve@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('verification_admin');

        $note = 'Documents checked at front desk. User confirmed address.';
        $this->actingAs($admin, 'admin')
            ->from(route('admin.users.show', $user))
            ->patch(route('admin.users.kyc.approve', $user), ['note' => $note])
            ->assertRedirect();

        $kyc = $user->fresh('kyc')?->kyc;
        $this->assertNotNull($kyc);
        $this->assertSame('approved', $kyc->kyc_status);
        $this->assertSame('verified', $kyc->nin_status);
        $this->assertTrue($kyc->nin_verified);
        $this->assertNotNull($kyc->nin_verified_at);
        $this->assertNull($kyc->nin_failure_reason);
        $this->assertNotNull($kyc->kyc_approved_at);
        $this->assertNull($kyc->kyc_rejection_reason);

        $act = Activity::query()->where('description', 'user.kyc_approved')->first();
        $this->assertNotNull($act);
        $props = $act->properties->toArray();
        $this->assertSame($note, $props['note'] ?? null);
    }

    #[Test]
    public function verification_admin_can_approve_when_nin_pending_but_kyc_status_still_not_started(): void
    {
        $user = User::factory()->create(['user_type' => UserType::User]);
        UserKyc::query()->create([
            'user_id' => $user->id,
            'nin' => '12345678901',
            'kyc_status' => 'not_started',
            'nin_status' => 'pending',
            'nin_verified' => false,
        ]);

        $admin = Admin::query()->create([
            'name' => 'Verifier',
            'email' => 'kyc-nin-pending@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('verification_admin');

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.users.kyc.approve', $user), [])
            ->assertRedirect();

        $this->assertSame('approved', $user->fresh('kyc')?->kyc?->kyc_status);
        $kyc = $user->fresh('kyc')?->kyc;
        $this->assertSame('verified', $kyc?->nin_status);
        $this->assertTrue((bool) $kyc?->nin_verified);
        $this->assertNotNull($kyc?->nin_verified_at);
    }

    #[Test]
    public function verification_admin_can_sync_nin_when_kyc_was_approved_but_nin_still_pending(): void
    {
        $user = User::factory()->create(['user_type' => UserType::User]);
        UserKyc::query()->create([
            'user_id' => $user->id,
            'kyc_status' => 'approved',
            'kyc_approved_at' => now()->subDay(),
            'nin_status' => 'pending',
            'nin_verified' => false,
        ]);

        $admin = Admin::query()->create([
            'name' => 'Verifier',
            'email' => 'kyc-legacy-sync@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('verification_admin');

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.users.kyc.approve', $user), [])
            ->assertRedirect();

        $kyc = $user->fresh('kyc')?->kyc;
        $this->assertSame('verified', $kyc?->nin_status);
        $this->assertTrue((bool) $kyc?->nin_verified);
        $this->assertNotNull($kyc?->nin_verified_at);
    }

    #[Test]
    public function approve_fails_when_kyc_already_approved(): void
    {
        $user = User::factory()->create(['user_type' => UserType::User]);
        UserKyc::query()->create([
            'user_id' => $user->id,
            'kyc_status' => 'approved',
            'nin_status' => 'verified',
            'nin_verified' => true,
            'nin_verified_at' => now(),
        ]);

        $admin = Admin::query()->create([
            'name' => 'Verifier',
            'email' => 'kyc-approve-2@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('verification_admin');

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.users.kyc.approve', $user), [])
            ->assertStatus(422);
    }

    #[Test]
    public function approve_fails_when_nin_verified_but_kyc_never_marked_pending(): void
    {
        $user = User::factory()->create(['user_type' => UserType::User]);
        UserKyc::query()->create([
            'user_id' => $user->id,
            'kyc_status' => 'not_started',
            'nin_status' => 'verified',
            'nin_verified' => true,
        ]);

        $admin = Admin::query()->create([
            'name' => 'Verifier',
            'email' => 'kyc-no-queue@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('verification_admin');

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.users.kyc.approve', $user), [])
            ->assertStatus(422);
    }

    #[Test]
    public function operations_admin_without_permission_cannot_approve_kyc(): void
    {
        $user = User::factory()->create(['user_type' => UserType::User]);
        UserKyc::query()->create([
            'user_id' => $user->id,
            'kyc_status' => 'pending',
            'nin_status' => 'pending',
        ]);

        $admin = Admin::query()->create([
            'name' => 'Ops',
            'email' => 'ops-no-kyc@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('operations_admin');

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.users.kyc.approve', $user), [])
            ->assertForbidden();
    }
}
