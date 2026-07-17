<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Mail\AdminLoginOtpMail;
use App\Models\Admin;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AdminLoginOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function superAdmin(): Admin
    {
        return Admin::query()->where('email', 'admin@iseowoapp.com')->firstOrFail();
    }

    private function defaultPassword(): string
    {
        $plain = (string) config('services.admin.default_password', '');

        return $plain !== '' ? $plain : 'Password@123';
    }

    #[Test]
    public function admin_login_skips_otp_when_config_disabled(): void
    {
        Mail::fake();
        Config::set('admin.login_otp_required', false);

        $this->post(route('admin.login.submit'), [
            'email' => 'admin@iseowoapp.com',
            'password' => $this->defaultPassword(),
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($this->superAdmin(), 'admin');
        Mail::assertNotSent(AdminLoginOtpMail::class);
    }

    #[Test]
    public function admin_login_requires_otp_when_config_enabled(): void
    {
        Mail::fake();
        Config::set('admin.login_otp_required', true);

        $this->post(route('admin.login.submit'), [
            'email' => 'admin@iseowoapp.com',
            'password' => $this->defaultPassword(),
            'remember_device' => false,
        ])->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
        Mail::assertSent(AdminLoginOtpMail::class);

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Auth/Login')
                ->where('otpPending', true)
                ->where('otpRequired', true));
    }

    #[Test]
    public function admin_can_complete_login_after_otp_verification(): void
    {
        Mail::fake();
        Config::set('admin.login_otp_required', true);

        $admin = $this->superAdmin();
        $plain = '445566';

        $this->post(route('admin.login.submit'), [
            'email' => $admin->email,
            'password' => $this->defaultPassword(),
        ]);

        Cache::put(
            'admin_login_otp:v1:'.$admin->id,
            password_hash($plain, PASSWORD_BCRYPT),
            now()->addMinutes(10),
        );

        $this->post(route('admin.login.verify-otp'), [
            'otp' => $plain,
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'admin');
    }

    #[Test]
    public function remember_device_skips_otp_on_next_login(): void
    {
        Mail::fake();
        Config::set('admin.login_otp_required', true);

        $admin = $this->superAdmin();
        $plain = '778899';

        $this->post(route('admin.login.submit'), [
            'email' => $admin->email,
            'password' => $this->defaultPassword(),
            'remember_device' => true,
        ]);

        Cache::put(
            'admin_login_otp:v1:'.$admin->id,
            password_hash($plain, PASSWORD_BCRYPT),
            now()->addMinutes(10),
        );

        $verifyResponse = $this->post(route('admin.login.verify-otp'), [
            'otp' => $plain,
        ]);

        $verifyResponse->assertRedirect(route('admin.dashboard'));
        $this->post(route('admin.logout'));

        Mail::fake();

        $trustedCookie = $verifyResponse->getCookie('admin_trusted_device');
        $this->assertNotNull($trustedCookie);

        $this->withCookie($trustedCookie->getName(), $trustedCookie->getValue())
            ->post(route('admin.login.submit'), [
                'email' => $admin->email,
                'password' => $this->defaultPassword(),
            ])
            ->assertRedirect(route('admin.dashboard'));

        Mail::assertNotSent(AdminLoginOtpMail::class);
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    #[Test]
    public function invalid_otp_is_rejected(): void
    {
        Config::set('admin.login_otp_required', true);

        $admin = $this->superAdmin();

        $this->post(route('admin.login.submit'), [
            'email' => $admin->email,
            'password' => $this->defaultPassword(),
        ]);

        Cache::put(
            'admin_login_otp:v1:'.$admin->id,
            password_hash('112233', PASSWORD_BCRYPT),
            now()->addMinutes(10),
        );

        $this->post(route('admin.login.verify-otp'), [
            'otp' => '999999',
        ])->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['otp']);

        $this->assertGuest('admin');
    }
}
