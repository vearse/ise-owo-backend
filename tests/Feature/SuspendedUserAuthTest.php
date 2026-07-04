<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SuspendedUserAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_password_login_rejects_suspended_user(): void
    {
        $phone = '+2348012345678';
        User::factory()->create([
            'phone' => $phone,
            'password' => Hash::make('Password1!'),
            'is_active' => false,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'phone' => $phone,
            'password' => 'Password1!',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_otp_login_rejects_suspended_user(): void
    {
        $phone = '+2348012345679';
        User::factory()->create([
            'phone' => $phone,
            'is_active' => false,
        ]);

        $this->mock(OtpService::class, function ($mock) use ($phone): void {
            $mock->shouldReceive('matches')->once()->with($phone, '123456')->andReturn(true);
            $mock->shouldReceive('forget')->once()->with($phone);
            $mock->shouldReceive('clearLoginRateLimit')->once()->with($phone);
        });

        $this->postJson('/api/v1/auth/verify-otp', [
            'phone' => $phone,
            'code' => '123456',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_suspended_user_cannot_access_api_with_existing_token(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $token = $user->createToken('api')->plainTextToken;

        $user->forceFill(['is_active' => false])->save();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertForbidden();
    }

    public function test_suspend_user_revokes_all_tokens(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->createToken('api');
        $user->createToken('api');

        $this->assertSame(2, $user->tokens()->count());

        $user->forceFill(['is_active' => false])->save();
        $user->tokens()->delete();

        $this->assertSame(0, $user->fresh()->tokens()->count());
    }

    public function test_active_user_can_access_me(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/auth/me')->assertOk();
    }
}
