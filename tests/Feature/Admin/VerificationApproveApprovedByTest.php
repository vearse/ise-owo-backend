<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Services\Admin\VerificationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class VerificationApproveApprovedByTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    #[Test]
    public function approve_sets_approved_by_when_panel_admin_email_matches_app_user(): void
    {
        Event::fake();

        $sharedEmail = 'Verifier-Link@Example.test';

        $approverAppUser = User::factory()->create([
            'email' => strtolower($sharedEmail),
        ]);

        $panelAdmin = Admin::query()->create([
            'name' => 'Verifier',
            'email' => $sharedEmail,
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        /** @var ArtisanProfile $profile */
        $profile = ArtisanProfile::factory()->create([
            'profile_status' => 'pending_review',
            'verification_submitted_at' => now(),
        ]);

        app(VerificationService::class)->approveArtisan($profile, $panelAdmin);

        $profile->refresh();

        $this->assertSame($approverAppUser->id, $profile->approved_by);
        $this->assertNotNull($profile->approved_at);
    }

    #[Test]
    public function approve_leaves_approved_by_null_when_no_matching_app_user_for_admin_email(): void
    {
        Event::fake();

        $panelAdmin = Admin::query()->create([
            'name' => 'Staff',
            'email' => 'only-on-panel@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        /** @var ArtisanProfile $profile */
        $profile = ArtisanProfile::factory()->create([
            'profile_status' => 'pending_review',
            'verification_submitted_at' => now(),
        ]);

        app(VerificationService::class)->approveArtisan($profile, $panelAdmin);

        $profile->refresh();

        $this->assertNull($profile->approved_by);
        $this->assertNotNull($profile->approved_at);
    }
}
