<?php

declare(strict_types=1);

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Support\Facades\Config;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class MarketingPublicPagesTest extends TestCase
{
    #[Test]
    public function home_auto_with_default_launch_at_shows_welcome(): void
    {
        Config::set('marketing.coming_soon_mode', 'auto');
        Config::set('marketing.launch_at', '2026-05-24 00:00:00');

        $this->assertTrue(Carbon::parse('2026-05-24 00:00:00')->isPast());

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Welcome'));
    }

    #[Test]
    public function services_landing_page_renders(): void
    {
        $this->get('/services')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Services'));
    }

    #[Test]
    public function services_list_page_renders(): void
    {
        $this->get('/services/list')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Services/List')
                ->has('categories')
                ->has('featuredCategorySlugs'));
    }

    #[Test]
    public function services_list_featured_slugs_are_limited_to_three(): void
    {
        $this->artisan('migrate');
        $this->seed(\Database\Seeders\ServiceCategorySeeder::class);

        $response = $this->get('/services/list')
            ->assertOk();

        $response->assertInertia(function (AssertableInertia $page): void {
            $page->component('Services/List')
                ->has('featuredCategorySlugs');

            $props = $page->toArray();
            $slugs = $props['props']['featuredCategorySlugs'] ?? [];
            $this->assertIsArray($slugs);
            $this->assertLessThanOrEqual(3, count($slugs));
            $this->assertGreaterThan(0, count($slugs));
        });
    }

    #[Test]
    public function for_you_redirects_to_services(): void
    {
        $this->get('/for-you')
            ->assertRedirect('/services');
    }

    #[Test]
    public function about_page_renders(): void
    {
        $this->get('/about')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('About'));
    }

    #[Test]
    public function code_of_conduct_page_renders(): void
    {
        $this->get('/code-of-conduct')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('CodeOfConduct'));
    }

    #[Test]
    public function safety_redirects_to_code_of_conduct(): void
    {
        $this->get('/safety')
            ->assertRedirect('/code-of-conduct');
    }

    #[Test]
    public function legal_pages_render(): void
    {
        $this->get('/privacy-policy')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('PrivacyPolicy'));

        $this->get('/terms')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Terms'));
    }

    #[Test]
    public function faq_page_renders(): void
    {
        $this->get('/faq')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Faq'));
    }

    #[Test]
    public function delete_account_page_renders(): void
    {
        $this->get('/delete-account')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('DeleteAccount'));
    }

    #[Test]
    public function inertia_shares_marketing_props(): void
    {
        Config::set('marketing.whatsapp_group_url', 'https://chat.whatsapp.com/test');

        $this->get('/faq')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('marketing')
                ->where('marketing.whatsapp_group_url', 'https://chat.whatsapp.com/test'));
    }
}
