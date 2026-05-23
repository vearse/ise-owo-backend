<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileSwitchCustomerShellKeepsArtisanRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_artisan_can_switch_customer_shell_without_losing_artisan_role(): void
    {
        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        ArtisanProfile::factory()->create([
            'user_id' => $user->id,
            'brand_name' => 'Test Artisan',
            'profile_status' => 'approved',
        ]);

        Sanctum::actingAs($user);

        $res = $this->postJson('/api/v1/profile/switch-role', ['user_type' => 'user']);
        $res->assertOk();
        $res->assertJsonPath('success', true);
        $res->assertJsonPath('data.user_type', 'artisan');

        $user->refresh();
        $this->assertSame(UserType::Artisan, $user->user_type);

        $prefs = UserSetting::mergedPreferencesForUser((int) $user->id);
        $this->assertTrue($prefs['browse_as_customer'] ?? false);
    }

    public function test_artisan_customer_shell_publish_coc_requires_browse_pref(): void
    {
        $artisanBrowsingCustomer = User::factory()->create(['user_type' => UserType::Artisan]);
        ArtisanProfile::factory()->create(['user_id' => $artisanBrowsingCustomer->id]);

        Sanctum::actingAs($artisanBrowsingCustomer);

        UserSetting::mergePreferences((int) $artisanBrowsingCustomer->id, ['browse_as_customer' => true]);

        $ok = $this->postJson('/api/v1/profile/code-of-conduct', ['context' => 'publish_job']);
        $ok->assertOk();
    }

    public function test_artisan_in_artisan_shell_cannot_publish_coc_until_customer_workspace(): void
    {
        $artisanOnly = User::factory()->create(['user_type' => UserType::Artisan]);
        ArtisanProfile::factory()->create(['user_id' => $artisanOnly->id]);

        Sanctum::actingAs($artisanOnly);

        UserSetting::mergePreferences((int) $artisanOnly->id, ['browse_as_customer' => false]);

        $denied = $this->postJson('/api/v1/profile/code-of-conduct', ['context' => 'publish_job']);
        $denied->assertForbidden();
    }

    public function test_customer_contact_coc_increments_customer_contact_count(): void
    {
        $user = User::factory()->create(['user_type' => UserType::User]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/profile/code-of-conduct', ['context' => 'contact_job'])
            ->assertOk()
            ->assertJsonPath('data.code_of_conduct_customer_contact_accept_count', 1);

        $user->refresh();
        $this->assertSame(1, (int) $user->code_of_conduct_customer_contact_accept_count);
        $this->assertNotNull($user->code_of_conduct_customer_contact_accepted_at);
    }

    public function test_artisan_contact_coc_increments_artisan_contact_count(): void
    {
        $artisan = User::factory()->create(['user_type' => UserType::Artisan]);
        ArtisanProfile::factory()->create(['user_id' => $artisan->id]);
        Sanctum::actingAs($artisan);

        UserSetting::mergePreferences((int) $artisan->id, ['browse_as_customer' => false]);

        $this->postJson('/api/v1/profile/code-of-conduct', ['context' => 'contact_job'])
            ->assertOk()
            ->assertJsonPath('data.code_of_conduct_artisan_contact_accept_count', 1);

        $artisan->refresh();
        $this->assertSame(1, (int) $artisan->code_of_conduct_artisan_contact_accept_count);
    }

    public function test_artisan_in_customer_shell_uses_customer_contact_coc_path(): void
    {
        $artisan = User::factory()->create(['user_type' => UserType::Artisan]);
        ArtisanProfile::factory()->create(['user_id' => $artisan->id]);
        Sanctum::actingAs($artisan);

        UserSetting::mergePreferences((int) $artisan->id, ['browse_as_customer' => true]);

        $this->postJson('/api/v1/profile/code-of-conduct', ['context' => 'contact_job'])
            ->assertOk()
            ->assertJsonPath('data.code_of_conduct_customer_contact_accept_count', 1)
            ->assertJsonPath('data.code_of_conduct_artisan_contact_accept_count', 0);
    }
}
