<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PinSecurityApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_set_pin_first_time_and_me_includes_flags(): void
    {
        $user = User::factory()->create([
            'password' => 'Password123',
        ]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/auth/pin', [
            'pin' => '1234',
            'pin_confirmation' => '1234',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.has_pin', true);

        $this->getJson('/api/v1/auth/me')->assertOk()
            ->assertJsonPath('data.has_pin', true)
            ->assertJsonPath('data.has_password', true)
            ->assertJsonPath('data.require_pin_for_sensitive_actions', false);
    }

    public function test_set_pin_rejected_when_already_set(): void
    {
        $user = User::factory()->create([
            'password' => 'Password123',
        ]);
        $user->forceFill([
            'pin_hash' => Hash::make('9999'),
            'pin_set_at' => now(),
        ])->save();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/auth/pin', [
            'pin' => '1234',
            'pin_confirmation' => '1234',
        ])->assertUnprocessable();
    }

    public function test_unlock_with_pin_or_password(): void
    {
        $user = User::factory()->create([
            'password' => 'Password123',
        ]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/auth/pin', [
            'pin' => '4242',
            'pin_confirmation' => '4242',
        ])->assertOk();

        $this->postJson('/api/v1/auth/unlock', ['pin' => '4242'])->assertOk();
        $this->postJson('/api/v1/auth/unlock', ['password' => 'Password123'])->assertOk();
        $this->postJson('/api/v1/auth/unlock', ['pin' => '0000'])->assertUnprocessable();
    }

    public function test_change_pin_with_current_password(): void
    {
        $user = User::factory()->create([
            'password' => 'Password123',
        ]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/auth/pin', [
            'pin' => '1111',
            'pin_confirmation' => '1111',
        ])->assertOk();

        $this->putJson('/api/v1/auth/pin', [
            'current_password' => 'Password123',
            'pin' => '2222',
            'pin_confirmation' => '2222',
        ])->assertOk();

        $this->postJson('/api/v1/auth/unlock', ['pin' => '2222'])->assertOk();
    }

    public function test_patch_pin_preferences(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->patchJson('/api/v1/auth/pin-preferences', [
            'require_pin_for_sensitive_actions' => true,
        ])->assertOk()
            ->assertJsonPath('data.require_pin_for_sensitive_actions', true);
    }

    public function test_password_change_rotates_token(): void
    {
        $this->flushHeaders();
        $user = User::factory()->create(['password' => 'Oldpass99']);
        $first = $user->createToken('api')->plainTextToken;

        $response = $this->putJson(
            '/api/v1/profile/password',
            [
                'current_password' => 'Oldpass99',
                'password' => 'Newpass88x',
                'password_confirmation' => 'Newpass88x',
            ],
            [
                'Authorization' => 'Bearer '.$first,
                'Accept' => 'application/json',
            ]
        );

        $response->assertOk();
        $newToken = $response->json('data.access_token');
        $this->assertNotSame($first, $newToken);
        $this->assertSame(
            1,
            DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->count()
        );

        [, $firstSecret] = explode('|', $first, 2);
        $firstHash = hash('sha256', $firstSecret);
        $this->assertNull(
            DB::table('personal_access_tokens')->where('token', $firstHash)->first(),
            'Old token hash should not exist after password change'
        );

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/auth/me', [
            'Authorization' => 'Bearer '.$first,
            'Accept' => 'application/json',
        ])->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/auth/me', [
            'Authorization' => 'Bearer '.$newToken,
            'Accept' => 'application/json',
        ])->assertOk();
    }

    public function test_reset_password_clears_pin_and_revokes_tokens(): void
    {
        $user = User::factory()->create([
            'phone' => '+2348011223344',
            'password' => 'Oldsecret1',
            'reset_otp' => '555666',
            'reset_otp_expires_at' => now()->addMinutes(10),
            'require_pin_for_sensitive_actions' => true,
        ]);
        $user->forceFill([
            'pin_hash' => Hash::make('3333'),
            'pin_set_at' => now(),
        ])->save();
        $user->refresh();
        $plain = $user->createToken('api')->plainTextToken;
        $this->assertSame(1, $user->tokens()->count());

        $this->postJson('/api/v1/auth/reset-password', [
            'phone' => '+2348011223344',
            'code' => '555666',
            'password' => 'Newsecret12',
            'password_confirmation' => 'Newsecret12',
        ])->assertOk();

        $user->refresh();
        $this->assertNull($user->pin_hash);
        $this->assertNull($user->pin_set_at);
        $this->assertFalse($user->require_pin_for_sensitive_actions);
        $this->assertTrue(Hash::check('Newsecret12', $user->password));
        $this->assertSame(0, $user->tokens()->count());

        $this->app['auth']->forgetGuards();
        $this->withToken($plain)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_login_response_includes_token_expires_at(): void
    {
        $user = User::factory()->create([
            'phone' => '+2348099900112',
            'password' => 'Password123',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'phone' => '+2348099900112',
            'password' => 'Password123',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'data' => ['access_token', 'user', 'token_expires_at'],
            ]);

        $expiresAt = $response->json('data.token_expires_at');
        $this->assertIsString($expiresAt);
        $parsed = \Carbon\Carbon::parse($expiresAt);
        $ttlDays = max(1, (int) config('sanctum.token_ttl_days', 90));
        $this->assertTrue($parsed->greaterThan(now()->addDays($ttlDays - 1)));
        $this->assertTrue($parsed->lessThan(now()->addDays($ttlDays + 1)));
    }
}
