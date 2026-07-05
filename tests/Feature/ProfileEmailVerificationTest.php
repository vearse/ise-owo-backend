<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\Country;
use App\Models\Lga;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileEmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        Mail::fake();
    }

    public function test_user_can_request_and_verify_email_otp(): void
    {
        $user = User::factory()->create([
            'user_type' => UserType::User,
            'email' => 'customer@example.com',
            'email_verified_at' => null,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/profile/email/request-verification')
            ->assertOk()
            ->assertJsonPath('data.email', 'customer@example.com');

        Mail::assertSent(\App\Mail\EmailVerificationOtpMail::class);

        $key = 'email_verify_otp:v1:'.$user->id.':'.hash('sha256', 'customer@example.com');
        $hash = Cache::get($key);
        $this->assertIsString($hash);

        $plain = '123456';
        Cache::put($key, password_hash($plain, PASSWORD_BCRYPT), now()->addMinutes(10));

        $this->postJson('/api/v1/profile/email/verify', ['code' => $plain])
            ->assertOk()
            ->assertJsonPath('data.is_email_verified', true);

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_changing_email_clears_verification(): void
    {
        $user = User::factory()->create([
            'user_type' => UserType::User,
            'email' => 'old@example.com',
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($user);

        $this->putJson('/api/v1/profile', ['email' => 'new@example.com'])
            ->assertOk()
            ->assertJsonPath('data.is_email_verified', false);

        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertSame('new@example.com', $user->fresh()->email);
    }

    public function test_public_artisan_profile_resolves_username_case_insensitively_and_user_id(): void
    {
        $x = $this->seedCatalog();
        $artisanUser = User::factory()->create([
            'user_type' => UserType::Artisan,
            'username' => 'ProPlumber',
        ]);
        $profile = ArtisanProfile::query()->create([
            'user_id' => $artisanUser->id,
            'profile_status' => 'approved',
            'is_available' => true,
            'base_lga_id' => $x['lga']->id,
            'base_state_id' => $x['lga']->state_id,
        ]);
        ArtisanService::query()->create([
            'artisan_profile_id' => $profile->id,
            'service_id' => $x['service']->id,
            'service_category_id' => $x['cat']->id,
            'status' => 'active',
        ]);

        $customer = User::factory()->create(['user_type' => UserType::User]);
        Sanctum::actingAs($customer);

        $this->getJson('/api/v1/artisans/proplumber')->assertOk()
            ->assertJsonPath('data.portfolio.id', $profile->id);

        $this->getJson("/api/v1/artisans/{$artisanUser->id}")->assertOk()
            ->assertJsonPath('data.portfolio.id', $profile->id);
    }

    /**
     * @return array{lga: Lga, cat: ServiceCategory, service: Service}
     */
    private function seedCatalog(): array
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
            'name' => 'Plumbing',
            'slug' => 'plumbing-email-test',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $service = Service::query()->create([
            'service_category_id' => $cat->id,
            'name' => 'Leak fix',
            'slug' => 'leak-fix-email',
            'price' => 5000,
            'avg_hours' => 1,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        return compact('lga', 'cat', 'service');
    }
}
