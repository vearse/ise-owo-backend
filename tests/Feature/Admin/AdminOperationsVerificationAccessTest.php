<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\ArtisanProfile;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AdminOperationsVerificationAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    #[Test]
    public function operations_admin_can_open_verification_queue(): void
    {
        ArtisanProfile::factory()->create([
            'profile_status' => 'pending_review',
            'verification_submitted_at' => now(),
        ]);

        $admin = Admin::query()->create([
            'name' => 'Ops Verifier',
            'email' => 'ops-verify@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('operations_admin');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.verification.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Admin/Artisans/Verification'));
    }

    #[Test]
    public function operations_admin_has_artisans_verify_permission(): void
    {
        $admin = Admin::query()->create([
            'name' => 'Ops',
            'email' => 'ops-perms@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('operations_admin');

        $this->assertTrue($admin->can('artisans.verify'));
        $this->assertTrue($admin->can('artisans.certificates'));
    }
}
