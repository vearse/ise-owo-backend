<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\UserType;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Models\UserKyc;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

final class AdminNinOverrideDetailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    #[Test]
    public function nin_override_persists_admin_details_and_logs_them(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);

        UserKyc::query()->create([
            'user_id' => $user->id,
            'nin' => '12345678901',
            'nin_verified' => false,
            'nin_status' => 'pending',
        ]);

        $profile = ArtisanProfile::factory()->create([
            'user_id' => $user->id,
            'profile_status' => 'pending_review',
            'verification_submitted_at' => now(),
        ]);

        $admin = Admin::query()->create([
            'name' => 'Verifier',
            'email' => 'nin-override@example.test',
            'password' => Hash::make('secret-secret'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('verification_admin');

        $this->actingAs($admin, 'admin');

        $reason = 'Emergency unblock per ops ticket #42.';
        $details = 'Called user on file mobile; verbal confirmation matches registration.';

        $this->from(route('admin.verification.index'))
            ->patch(route('admin.verification.nin-override', $profile), [
                'nin_verified' => true,
                'nin_status' => 'verified',
                'reason' => $reason,
                'admin_details' => $details,
            ])
            ->assertRedirect();

        $kyc = $user->fresh('kyc')?->kyc;
        $this->assertNotNull($kyc);
        $this->assertTrue($kyc->nin_verified);
        $this->assertSame('verified', $kyc->nin_status);
        $this->assertSame($details, $kyc->nin_admin_verification_detail);

        /** @var Activity|null $act */
        $act = Activity::query()->where('description', 'artisan.nin_override')->first();
        $this->assertNotNull($act);
        $props = $act->properties->toArray();
        $this->assertSame($reason, $props['reason'] ?? null);
        $this->assertSame($details, $props['admin_details'] ?? null);
    }
}
