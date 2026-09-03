<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class PostHogWebConfigTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function public_pages_share_posthog_config(): void
    {
        config([
            'posthog.key' => 'phc_test_public_key',
            'posthog.host' => 'https://us.i.posthog.com',
            'app.env' => 'production',
        ]);

        $this->get('/about')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('About')
                ->has('posthog')
                ->where('posthog.enabled', true)
                ->where('posthog.api_key', 'phc_test_public_key')
                ->where('posthog.host', 'https://us.i.posthog.com')
                ->where('posthog.app_env', 'production'));
    }

    #[Test]
    public function admin_pages_do_not_share_posthog_config(): void
    {
        config([
            'posthog.key' => 'phc_test_public_key',
            'posthog.host' => 'https://us.i.posthog.com',
            'app.env' => 'production',
        ]);

        $this->get('/admin/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Auth/Login')
                ->missing('posthog'));
    }

    #[Test]
    public function posthog_is_disabled_on_staging_even_for_public_pages(): void
    {
        config([
            'posthog.key' => 'phc_test_public_key',
            'posthog.host' => 'https://us.i.posthog.com',
            'app.env' => 'staging',
        ]);

        $this->app->detectEnvironment(fn () => 'staging');

        $this->get('/faq')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Faq')
                ->has('posthog')
                ->where('posthog.enabled', false)
                ->where('posthog.api_key', 'phc_test_public_key'));
    }

    #[Test]
    public function posthog_is_disabled_on_local_even_for_public_pages(): void
    {
        config([
            'posthog.key' => 'phc_test_public_key',
            'posthog.host' => 'https://us.i.posthog.com',
            'app.env' => 'local',
        ]);

        $this->app->detectEnvironment(fn () => 'local');

        $this->get('/faq')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Faq')
                ->has('posthog')
                ->where('posthog.enabled', false)
                ->where('posthog.api_key', 'phc_test_public_key'));
    }
}
