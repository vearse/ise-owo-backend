<?php

namespace Tests\Feature;

use App\Models\TrustedDevice;
use App\Models\User;
use App\Services\Auth\OtpService;
use App\Services\Auth\TrustedDeviceService;
use App\Services\Sms\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TrustedDeviceAuthTest extends TestCase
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

    /**
     * @return array<string, string>
     */
    private function devicePayload(string $deviceId = 'test-android-device-001'): array
    {
        return [
            'device_id' => $deviceId,
            'platform' => 'android',
            'device_name' => 'Pixel Test',
            'app_version' => '1.0.0',
        ];
    }

    private function seedDeviceLoginOtp(string $phone, string $plain = '112233'): void
    {
        $key = OtpService::deviceLoginCacheKeyForNormalizedPhone($phone);
        Cache::put($key, password_hash($plain, PASSWORD_BCRYPT), now()->addMinutes(10));
    }

    public function test_register_with_device_creates_trusted_device(): void
    {
        $phone = '+2348099887766';
        $device = $this->devicePayload('register-device-1');

        $this->postJson('/api/v1/auth/request-otp', ['phone' => $phone])->assertOk();

        $key = OtpService::cacheKeyForNormalizedPhone($phone);
        Cache::put($key, password_hash('123456', PASSWORD_BCRYPT), now()->addMinutes(10));

        $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Trusted',
            'last_name' => 'User',
            'phone' => $phone,
            'otp' => '123456',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'user_type' => 'user',
            ...$device,
        ])->assertCreated();

        $user = User::query()->where('phone', $phone)->first();
        $this->assertNotNull($user);

        $hash = app(TrustedDeviceService::class)->hashDeviceId('android', 'register-device-1');
        $this->assertDatabaseHas('trusted_devices', [
            'user_id' => $user->id,
            'device_id_hash' => $hash,
            'is_active' => true,
        ]);
    }

    public function test_trusted_device_login_skips_otp(): void
    {
        $phone = '+2348099776655';
        $device = $this->devicePayload('trusted-login-device');

        $this->postJson('/api/v1/auth/request-otp', ['phone' => $phone])->assertOk();
        Cache::put(
            OtpService::cacheKeyForNormalizedPhone($phone),
            password_hash('123456', PASSWORD_BCRYPT),
            now()->addMinutes(10),
        );

        $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Skip',
            'last_name' => 'Otp',
            'phone' => $phone,
            'otp' => '123456',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            ...$device,
        ])->assertCreated();

        $this->postJson('/api/v1/auth/login', [
            'phone' => $phone,
            'password' => 'Password123',
            ...$device,
        ])->assertOk()
            ->assertJsonPath('data.otp_required', false)
            ->assertJsonStructure(['data' => ['access_token', 'user']]);
    }

    public function test_untrusted_device_login_requires_otp(): void
    {
        $phone = '+2348099665544';
        User::factory()->create([
            'phone' => $phone,
            'password' => 'Password123',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'phone' => $phone,
            'password' => 'Password123',
            ...$this->devicePayload('new-device-xyz'),
        ]);

        $response->assertOk()
            ->assertJsonPath('data.otp_required', true)
            ->assertJsonPath('data.otp_channel', 'sms')
            ->assertJsonStructure(['data' => ['login_session_token', 'phone', 'otp_channel', 'otp_destination_masked']])
            ->assertJsonMissing(['data' => ['access_token']]);
    }

    public function test_bypass_account_login_skips_untrusted_device_otp(): void
    {
        $phone = '+2349079587368';
        User::factory()->create([
            'phone' => $phone,
            'password' => 'Password123',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'phone' => $phone,
            'password' => 'Password123',
            ...$this->devicePayload('ios-review-device'),
        ])->assertOk()
            ->assertJsonPath('data.otp_required', false)
            ->assertJsonStructure(['data' => ['access_token', 'user']]);
    }

    public function test_bypass_account_login_skips_device_id_when_required(): void
    {
        config(['trusted_devices.require_device_id' => true]);

        $phone = '+2349079587368';
        User::factory()->create([
            'phone' => $phone,
            'password' => 'Password123',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'phone' => $phone,
            'password' => 'Password123',
        ])->assertOk()
            ->assertJsonPath('data.otp_required', false)
            ->assertJsonStructure(['data' => ['access_token', 'user']]);
    }

    public function test_untrusted_device_login_prefers_verified_email_for_otp(): void
    {
        $phone = '+2348099665500';
        User::factory()->create([
            'phone' => $phone,
            'password' => 'Password123',
            'email' => 'owner@example.com',
            'email_verified_at' => now(),
        ]);

        \Illuminate\Support\Facades\Mail::fake();

        $response = $this->postJson('/api/v1/auth/login', [
            'phone' => $phone,
            'password' => 'Password123',
            ...$this->devicePayload('email-otp-device'),
        ]);

        $response->assertOk()
            ->assertJsonPath('data.otp_required', true)
            ->assertJsonPath('data.otp_channel', 'email')
            ->assertJsonPath('data.otp_destination_masked', 'o****@example.com');

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\DeviceLoginOtpMail::class);

        $token = $response->json('data.login_session_token');
        app(OtpService::class)->clearDeviceLoginRateLimit($phone);

        $this->postJson('/api/v1/auth/resend-login-otp', [
            'login_session_token' => $token,
            'channel' => 'sms',
        ])->assertOk()
            ->assertJsonPath('data.otp_channel', 'sms');
    }

    public function test_verify_login_otp_without_remember_does_not_trust_device(): void
    {
        $phone = '+2348099554433';
        User::factory()->create([
            'phone' => $phone,
            'password' => 'Password123',
        ]);
        $device = $this->devicePayload('once-only-device');

        $login = $this->postJson('/api/v1/auth/login', [
            'phone' => $phone,
            'password' => 'Password123',
            ...$device,
        ])->assertOk();

        $token = $login->json('data.login_session_token');
        $this->seedDeviceLoginOtp($phone, '445566');

        $this->postJson('/api/v1/auth/verify-login-otp', [
            'phone' => $phone,
            'code' => '445566',
            'login_session_token' => $token,
            'remember_device' => false,
            ...$device,
        ])->assertOk()
            ->assertJsonStructure(['data' => ['access_token', 'user']]);

        $user = User::query()->where('phone', $phone)->first();
        $this->assertSame(0, TrustedDevice::query()->where('user_id', $user->id)->where('is_active', true)->count());
    }

    public function test_verify_login_otp_with_remember_trusts_device(): void
    {
        $phone = '+2348099443322';
        User::factory()->create([
            'phone' => $phone,
            'password' => 'Password123',
        ]);
        $device = $this->devicePayload('remember-me-device');

        $login = $this->postJson('/api/v1/auth/login', [
            'phone' => $phone,
            'password' => 'Password123',
            ...$device,
        ])->assertOk();

        $sessionToken = $login->json('data.login_session_token');
        $this->seedDeviceLoginOtp($phone, '778899');

        $this->postJson('/api/v1/auth/verify-login-otp', [
            'phone' => $phone,
            'code' => '778899',
            'login_session_token' => $sessionToken,
            'remember_device' => true,
            ...$device,
        ])->assertOk();

        $user = User::query()->where('phone', $phone)->first();
        $hash = app(TrustedDeviceService::class)->hashDeviceId('android', 'remember-me-device');
        $this->assertDatabaseHas('trusted_devices', [
            'user_id' => $user->id,
            'device_id_hash' => $hash,
            'is_active' => true,
        ]);
    }

    public function test_revoke_device_forces_otp_on_next_login(): void
    {
        $phone = '+2348099332211';
        $device = $this->devicePayload('revoke-test-device');

        User::factory()->create([
            'phone' => $phone,
            'password' => 'Password123',
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'phone' => $phone,
            'password' => 'Password123',
            ...$device,
        ])->assertOk();

        $sessionToken = $login->json('data.login_session_token');
        $this->seedDeviceLoginOtp($phone, '101010');

        $auth = $this->postJson('/api/v1/auth/verify-login-otp', [
            'phone' => $phone,
            'code' => '101010',
            'login_session_token' => $sessionToken,
            'remember_device' => true,
            ...$device,
        ])->assertOk();

        $accessToken = $auth->json('data.access_token');

        $list = $this->withToken($accessToken)
            ->getJson('/api/v1/auth/trusted-devices', $device)
            ->assertOk();

        $deviceId = $list->json('data.devices.0.id');
        $this->assertNotNull($deviceId);

        $this->withToken($accessToken)
            ->deleteJson("/api/v1/auth/trusted-devices/{$deviceId}")
            ->assertOk();

        $this->postJson('/api/v1/auth/login', [
            'phone' => $phone,
            'password' => 'Password123',
            ...$device,
        ])->assertOk()
            ->assertJsonPath('data.otp_required', true);
    }

    public function test_password_reset_revokes_trusted_devices(): void
    {
        $phone = '+2348099221100';
        $device = $this->devicePayload('reset-revoke-device');

        $this->postJson('/api/v1/auth/request-otp', ['phone' => $phone])->assertOk();
        Cache::put(
            OtpService::cacheKeyForNormalizedPhone($phone),
            password_hash('123456', PASSWORD_BCRYPT),
            now()->addMinutes(10),
        );

        $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Reset',
            'last_name' => 'User',
            'phone' => $phone,
            'otp' => '123456',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            ...$device,
        ])->assertCreated();

        $user = User::query()->where('phone', $phone)->first();
        $this->assertSame(1, TrustedDevice::query()->where('user_id', $user->id)->where('is_active', true)->count());

        $user->forceFill([
            'reset_otp' => '999888',
            'reset_otp_expires_at' => now()->addMinutes(20),
        ])->save();

        $this->postJson('/api/v1/auth/reset-password', [
            'phone' => $phone,
            'code' => '999888',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertOk();

        $this->assertSame(
            0,
            TrustedDevice::query()->where('user_id', $user->id)->where('is_active', true)->count(),
        );
    }

    public function test_invalid_login_session_token_rejected(): void
    {
        $phone = '+2348099110099';
        User::factory()->create([
            'phone' => $phone,
            'password' => 'Password123',
        ]);
        $device = $this->devicePayload();

        $this->seedDeviceLoginOtp($phone, '121212');

        $this->postJson('/api/v1/auth/verify-login-otp', [
            'phone' => $phone,
            'code' => '121212',
            'login_session_token' => '00000000-0000-4000-8000-000000000000',
            'remember_device' => false,
            ...$device,
        ])->assertUnprocessable();
    }

    public function test_login_without_device_id_requires_otp(): void
    {
        $phone = '+2348099009988';
        User::factory()->create([
            'phone' => $phone,
            'password' => 'Password123',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'phone' => $phone,
            'password' => 'Password123',
        ])->assertOk()
            ->assertJsonPath('data.otp_required', true);
    }

    public function test_expire_inactive_command_noop_when_disabled(): void
    {
        config(['trusted_devices.inactivity_expiry_days' => 0]);

        $this->artisan('trusted-devices:expire-inactive')
            ->expectsOutputToContain('Inactivity expiry is disabled')
            ->assertSuccessful();
    }
}
