<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\OtpService;
use App\Services\Sms\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mock(SmsService::class, function ($mock): void {
            $mock->shouldReceive('sendMessage')->zeroOrMoreTimes()->andReturn();
        });
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_request_otp_rejects_registered_phone(): void
    {
        $phone = '+2348012345678';
        User::factory()->create(['phone' => $phone]);

        $this->postJson('/api/v1/auth/request-otp', ['phone' => $phone])
            ->assertUnprocessable()
            ->assertJsonPath('errors.code', 'phone_already_registered')
            ->assertJsonPath('errors.phone', $phone);
    }

    public function test_request_otp_returns_success(): void
    {
        $response = $this->postJson('/api/v1/auth/request-otp', [
            'phone' => '+2348012345678',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.phone', '+2348012345678');
    }

    public function test_request_otp_enforces_cooldown(): void
    {
        $phone = '+2348011111111';
        $this->postJson('/api/v1/auth/request-otp', ['phone' => $phone])->assertOk();
        $this->postJson('/api/v1/auth/request-otp', ['phone' => $phone])
            ->assertUnprocessable()
            ->assertJsonPath('errors.code', 'otp_cooldown');
    }

    public function test_request_otp_locks_after_burst(): void
    {
        $phone = '+2348022222222';

        $this->postJson('/api/v1/auth/request-otp', ['phone' => $phone])->assertOk();
        $this->travel(91)->seconds();
        $this->postJson('/api/v1/auth/request-otp', ['phone' => $phone])->assertOk();
        $this->travel(91)->seconds();
        $this->postJson('/api/v1/auth/request-otp', ['phone' => $phone])->assertOk();

        $this->postJson('/api/v1/auth/request-otp', ['phone' => $phone])
            ->assertUnprocessable()
            ->assertJsonPath('errors.code', 'otp_locked');

        $this->travelBack();
    }

    public function test_register_and_login_flow(): void
    {
        $phone = '+2348099988776';

        User::factory()->create([
            'phone' => '+2348011000099',
            'referral_code' => 'FRIEND123',
        ]);

        $this->postJson('/api/v1/auth/request-otp', ['phone' => $phone])->assertOk();

        $key = OtpService::cacheKeyForNormalizedPhone($phone);
        $hash = Cache::get($key);
        $this->assertNotNull($hash);
        $plain = '123456';
        Cache::put($key, password_hash($plain, PASSWORD_BCRYPT), now()->addMinutes(10));

        $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Test',
            'middle_name' => 'Middle',
            'last_name' => 'User',
            'phone' => $phone,
            'otp' => $plain,
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'user_type' => 'user',
            'referral_code' => 'FRIEND123',
            'device_id' => 'legacy-test-device',
            'platform' => 'android',
        ])->assertCreated()
            ->assertJsonPath('data.user.first_name', 'Test')
            ->assertJsonPath('data.user.middle_name', 'Middle')
            ->assertJsonPath('data.user.last_name', 'User')
            ->assertJsonPath('data.user.name', 'Test User');

        $username = User::query()->where('phone', $phone)->value('username');
        $this->assertNotNull($username);
        $this->assertStringStartsWith('test_user', $username);
        $this->assertDoesNotMatchRegularExpression('/\d{4}$/', $username);

        $this->postJson('/api/v1/auth/login', [
            'phone' => $phone,
            'password' => 'Password123',
            'device_id' => 'legacy-test-device',
            'platform' => 'android',
        ])->assertOk()
            ->assertJsonPath('data.otp_required', false)
            ->assertJsonStructure(['data' => ['access_token', 'user']]);
    }

    public function test_verify_otp_existing_user(): void
    {
        $phone = '+2348077766655';
        User::factory()->create([
            'phone' => $phone,
            'password' => 'Password123',
            'is_phone_verified' => false,
        ]);

        $key = OtpService::cacheKeyForNormalizedPhone($phone);
        $plain = '654321';
        Cache::put($key, password_hash($plain, PASSWORD_BCRYPT), now()->addMinutes(10));

        $this->postJson('/api/v1/auth/verify-otp', [
            'phone' => $phone,
            'code' => $plain,
        ])->assertOk()
            ->assertJsonPath('data.registration_required', false)
            ->assertJsonStructure(['data' => ['access_token', 'user']]);
    }

    public function test_forgot_password_respects_same_limiter_as_distinct_purpose(): void
    {
        $phone = '+2348033333333';
        User::factory()->create(['phone' => $phone, 'password' => 'Password123']);

        $this->postJson('/api/v1/auth/forgot-password', ['phone' => $phone])->assertOk();
        $this->postJson('/api/v1/auth/forgot-password', ['phone' => $phone])
            ->assertUnprocessable()
            ->assertJsonPath('errors.code', 'otp_cooldown');

        $this->postJson('/api/v1/auth/request-otp', ['phone' => '+2348044444444'])->assertOk();
    }

    public function test_forgot_password_unknown_phone_returns_same_success_without_sending_sms(): void
    {
        $this->mock(SmsService::class, function ($mock): void {
            $mock->shouldNotReceive('sendMessage');
        });

        $this->postJson('/api/v1/auth/forgot-password', [
            'phone' => '+2348099999999',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'If the phone exists, a reset code was sent.')
            ->assertJsonPath('data.otp_channel', 'sms');

        $this->assertDatabaseMissing('users', ['phone' => '+2348099999999']);
    }

    public function test_forgot_password_prefers_verified_email(): void
    {
        $phone = '+2348033333344';
        User::factory()->create([
            'phone' => $phone,
            'password' => 'Password123',
            'email' => 'reset@example.com',
            'email_verified_at' => now(),
        ]);

        \Illuminate\Support\Facades\Mail::fake();

        $this->postJson('/api/v1/auth/forgot-password', ['phone' => $phone])
            ->assertOk()
            ->assertJsonPath('data.otp_channel', 'email')
            ->assertJsonPath('data.otp_destination_masked', 'r****@example.com');

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\PasswordResetOtpMail::class);

        app(\App\Services\Auth\OtpService::class)->clearLoginRateLimit($phone);
        // clear password reset limiter
        app(\App\Services\Auth\OtpSendRateLimiter::class)->clear(
            $phone,
            \App\Services\Auth\OtpSendRateLimiter::PURPOSE_PASSWORD_RESET,
        );

        $this->postJson('/api/v1/auth/forgot-password', [
            'phone' => $phone,
            'channel' => 'sms',
        ])
            ->assertOk()
            ->assertJsonPath('data.otp_channel', 'sms');
    }

    public function test_forgot_pin_prefers_verified_email(): void
    {
        $phone = '+2348033333355';
        User::factory()->create([
            'phone' => $phone,
            'password' => 'Password123',
            'email' => 'pinreset@example.com',
            'email_verified_at' => now(),
        ]);

        \Illuminate\Support\Facades\Mail::fake();

        $this->postJson('/api/v1/auth/pin/forgot', ['phone' => $phone])
            ->assertOk()
            ->assertJsonPath('data.otp_channel', 'email');

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\PinResetOtpMail::class);
    }

    public function test_register_rejects_weak_password(): void
    {
        $phone = '+2348098877665';

        $this->postJson('/api/v1/auth/request-otp', ['phone' => $phone])->assertOk();

        $key = OtpService::cacheKeyForNormalizedPhone($phone);
        $plain = '123456';
        Cache::put($key, password_hash($plain, PASSWORD_BCRYPT), now()->addMinutes(10));

        $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Test',
            'last_name' => 'User',
            'phone' => $phone,
            'otp' => $plain,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'user_type' => 'user',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_login_failure_uses_same_message_for_unknown_phone_and_wrong_password(): void
    {
        $phone = '+2348011122233';
        User::factory()->create(['phone' => $phone, 'password' => 'Password123']);

        $expected = 'Invalid phone or password.';

        $unknownPhoneResponse = $this->postJson('/api/v1/auth/login', [
            'phone' => '+2348099999999',
            'password' => 'Password123',
        ])->assertUnprocessable();

        $wrongPasswordResponse = $this->postJson('/api/v1/auth/login', [
            'phone' => $phone,
            'password' => 'WrongPassword123',
        ])->assertUnprocessable();

        $this->assertSame($expected, $unknownPhoneResponse->json('message'));
        $this->assertSame($expected, $wrongPasswordResponse->json('message'));
        $this->assertSame($expected, $unknownPhoneResponse->json('errors.phone.0'));
        $this->assertSame($expected, $wrongPasswordResponse->json('errors.phone.0'));
        $this->assertSame($expected, $wrongPasswordResponse->json('errors.password.0'));
        $this->assertSame('invalid_credentials', $wrongPasswordResponse->json('errors.code'));
    }
}
