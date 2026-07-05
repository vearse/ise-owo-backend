<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ArtisanProfileDeepLinkTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function artisan_profile_link_page_renders_for_username(): void
    {
        $this->get('/artisan/demo-artisan')
            ->assertOk()
            ->assertSee('Open in Ise Owo')
            ->assertSee('@demo-artisan');
    }

    #[Test]
    public function apple_app_site_association_endpoint_is_available(): void
    {
        $this->get('/.well-known/apple-app-site-association')
            ->assertOk()
            ->assertJsonStructure(['applinks']);
    }

    #[Test]
    public function android_asset_links_endpoint_is_available(): void
    {
        $this->get('/.well-known/assetlinks.json')
            ->assertOk()
            ->assertJson([]);
    }
}
