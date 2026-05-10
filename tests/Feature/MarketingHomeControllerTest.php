<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class MarketingHomeControllerTest extends TestCase
{
    #[Test]
    public function home_shows_welcome_when_coming_soon_mode_never(): void
    {
        Config::set('marketing.coming_soon_mode', 'never');

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Welcome'));
    }

    #[Test]
    public function home_shows_coming_soon_when_mode_always(): void
    {
        Config::set('marketing.coming_soon_mode', 'always');

        $this->get('/')
            ->assertOk()
            ->assertSee('Join the Artisan community on WhatsApp', false)
            ->assertSee('Click to join', false)
            ->assertSee('Skilled', false);
    }

    #[Test]
    public function home_auto_before_launch_shows_coming_soon(): void
    {
        Config::set('marketing.coming_soon_mode', 'auto');
        Config::set('marketing.launch_at', now()->addDay()->toDateTimeString());

        $this->get('/')
            ->assertOk()
            ->assertSee('Join the Artisan community on WhatsApp', false)
            ->assertSee('Click to join', false);
    }

    #[Test]
    public function home_auto_after_launch_shows_welcome(): void
    {
        Config::set('marketing.coming_soon_mode', 'auto');
        Config::set('marketing.launch_at', now()->subMinute()->toDateTimeString());

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Welcome'));
    }
}
