<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
    }

    public function test_request_otp_returns_success(): void
    {
        $response = $this->postJson('/api/v1/auth/request-otp', [
            'phone' => '+2348012345678',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_register_and_login_flow(): void
    {
        $phone = '+2348099988776';

        $this->postJson('/api/v1/auth/request-otp', ['phone' => $phone])->assertOk();

        $key = 'auth_otp:'.$phone;
        $hash = Cache::get($key);
        $this->assertNotNull($hash);
        $plain = '123456';
        Cache::put($key, password_hash($plain, PASSWORD_BCRYPT), now()->addMinutes(10));

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'phone' => $phone,
            'otp' => $plain,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'user_type' => 'user',
        ])->assertCreated()
            ->assertJsonPath('data.user.name', 'Test User');

        $this->postJson('/api/v1/auth/login', [
            'phone' => $phone,
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonStructure(['data' => ['access_token', 'user']]);
    }

    public function test_verify_otp_existing_user(): void
    {
        $phone = '+2348077766655';
        User::factory()->create([
            'phone' => $phone,
            'password' => 'password123',
            'is_phone_verified' => false,
        ]);

        $this->postJson('/api/v1/auth/request-otp', ['phone' => $phone])->assertOk();

        $key = 'auth_otp:'.$phone;
        $plain = '654321';
        Cache::put($key, password_hash($plain, PASSWORD_BCRYPT), now()->addMinutes(10));

        $this->postJson('/api/v1/auth/verify-otp', [
            'phone' => $phone,
            'code' => $plain,
        ])->assertOk()
            ->assertJsonPath('data.registration_required', false)
            ->assertJsonStructure(['data' => ['access_token', 'user']]);
    }
}
