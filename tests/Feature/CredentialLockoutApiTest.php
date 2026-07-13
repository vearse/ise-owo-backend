<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\CredentialAttemptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CredentialLockoutApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_pin_unlock_warns_after_third_failure_and_locks_at_five(): void
    {
        $user = User::factory()->create(['password' => 'Password123']);
        $user->forceFill([
            'pin_hash' => Hash::make('4242'),
            'pin_set_at' => now(),
        ])->save();
        Sanctum::actingAs($user);

        for ($i = 1; $i <= 2; $i++) {
            $this->postJson('/api/v1/auth/unlock', ['pin' => '0000'])
                ->assertUnprocessable()
                ->assertJsonPath('errors.code', 'pin_incorrect');
        }

        $this->postJson('/api/v1/auth/unlock', ['pin' => '0000'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.attempts_remaining', 2)
            ->assertJsonPath('errors.code', 'pin_incorrect');

        $this->postJson('/api/v1/auth/unlock', ['pin' => '0000'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.attempts_remaining', 1);

        $this->postJson('/api/v1/auth/unlock', ['pin' => '0000'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.code', 'pin_locked')
            ->assertJsonPath('errors.pin_locked', true);

        $user->refresh();
        $this->assertNotNull($user->pin_locked_at);
        $this->assertSame(5, (int) $user->pin_failed_attempts);

        $this->postJson('/api/v1/auth/unlock', ['pin' => '4242'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.code', 'pin_locked');
    }

    public function test_successful_pin_unlock_resets_attempt_counter(): void
    {
        $user = User::factory()->create(['password' => 'Password123']);
        $user->forceFill([
            'pin_hash' => Hash::make('4242'),
            'pin_set_at' => now(),
            'pin_failed_attempts' => 3,
        ])->save();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/auth/unlock', ['pin' => '4242'])->assertOk();

        $user->refresh();
        $this->assertSame(0, (int) $user->pin_failed_attempts);
        $this->assertNull($user->pin_locked_at);
    }

    public function test_legacy_six_digit_pin_still_unlocks(): void
    {
        $user = User::factory()->create(['password' => 'Password123']);
        $user->forceFill([
            'pin_hash' => Hash::make('424242'),
            'pin_set_at' => now(),
        ])->save();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/auth/unlock', ['pin' => '424242'])->assertOk();
    }

    public function test_set_pin_requires_exactly_four_digits(): void
    {
        $user = User::factory()->create(['password' => 'Password123']);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/auth/pin', [
            'pin' => '123456',
            'pin_confirmation' => '123456',
        ])->assertUnprocessable();

        $this->postJson('/api/v1/auth/pin', [
            'pin' => '1234',
            'pin_confirmation' => '1234',
        ])->assertOk()
            ->assertJsonPath('data.has_pin', true);
    }

    public function test_pin_reset_via_otp_clears_lock(): void
    {
        $user = User::factory()->create([
            'phone' => '+2348011223344',
            'password' => 'Password123',
        ]);
        $user->forceFill([
            'pin_hash' => Hash::make('1111'),
            'pin_set_at' => now(),
            'pin_failed_attempts' => 5,
            'pin_locked_at' => now(),
            'pin_reset_otp' => '654321',
            'pin_reset_otp_expires_at' => now()->addMinutes(10),
        ])->save();

        $this->postJson('/api/v1/auth/pin/reset', [
            'phone' => '+2348011223344',
            'code' => '654321',
            'pin' => '9876',
            'pin_confirmation' => '9876',
        ])->assertOk();

        $user->refresh();
        $this->assertNull($user->pin_locked_at);
        $this->assertSame(0, (int) $user->pin_failed_attempts);
        $this->assertTrue(Hash::check('9876', $user->pin_hash));

        Sanctum::actingAs($user);
        $this->postJson('/api/v1/auth/unlock', ['pin' => '9876'])->assertOk();
    }

    public function test_forgot_pin_stores_otp_when_sms_skipped(): void
    {
        $user = User::factory()->create([
            'phone' => '+2348099988776',
            'password' => 'Password123',
        ]);

        $this->postJson('/api/v1/auth/pin/forgot', [
            'phone' => '+2348099988776',
        ])->assertOk();

        $user->refresh();
        $this->assertNotNull($user->pin_reset_otp);
        $this->assertNotNull($user->pin_reset_otp_expires_at);
    }

    public function test_password_unlock_locks_after_five_failures(): void
    {
        $user = User::factory()->create(['password' => 'Password123']);
        Sanctum::actingAs($user);

        for ($i = 1; $i <= 4; $i++) {
            $this->postJson('/api/v1/auth/unlock', ['password' => 'wrong'])
                ->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/unlock', ['password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.code', 'password_locked')
            ->assertJsonPath('errors.password_locked', true);

        $this->assertSame(
            CredentialAttemptService::MAX_ATTEMPTS,
            (int) $user->fresh()->password_failed_attempts
        );
    }
}
