<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AppSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

final class AppMarketingApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_explainer_video_urls_from_config(): void
    {
        Config::set('marketing.customer_explainer_video_url', 'https://youtu.be/q_mGJMULnzc?si=test');
        Config::set('marketing.artisan_explainer_video_url', 'https://youtu.be/q_mGJMULnzc?si=test');

        $this->getJson('/api/v1/app/marketing')
            ->assertOk()
            ->assertJsonPath('data.customer_explainer_video_url', 'https://youtu.be/q_mGJMULnzc?si=test')
            ->assertJsonPath('data.artisan_explainer_video_url', 'https://youtu.be/q_mGJMULnzc?si=test');
    }

    public function test_returns_default_artisan_browse_card_when_settings_absent(): void
    {
        $this->getJson('/api/v1/app/marketing')
            ->assertOk()
            ->assertJsonPath('data.artisan_browse_card.section_header', AppSetting::DEFAULT_ARTISAN_BROWSE_CARD_SECTION_HEADER)
            ->assertJsonPath('data.artisan_browse_card.headlines', AppSetting::DEFAULT_ARTISAN_BROWSE_CARD_HEADLINES)
            ->assertJsonPath(
                'data.artisan_browse_card.headline_rotate_seconds',
                AppSetting::DEFAULT_ARTISAN_BROWSE_CARD_HEADLINE_ROTATE_SECONDS,
            )
            ->assertJsonPath('data.artisan_browse_card.promo_line_2', AppSetting::DEFAULT_ARTISAN_BROWSE_CARD_PROMO_LINE_2)
            ->assertJsonPath('data.artisan_browse_card.promo_line_3', AppSetting::DEFAULT_ARTISAN_BROWSE_CARD_PROMO_LINE_3);
    }

    public function test_returns_overridden_artisan_browse_card_from_app_settings(): void
    {
        AppSetting::putString(AppSetting::KEY_ARTISAN_BROWSE_CARD_SECTION_HEADER, 'Explore other services');
        AppSetting::putJsonStringArray(
            AppSetting::KEY_ARTISAN_BROWSE_CARD_HEADLINES,
            ['Custom headline A', 'Custom headline B'],
        );
        AppSetting::putInt(AppSetting::KEY_ARTISAN_BROWSE_CARD_HEADLINE_ROTATE_SECONDS, 7200);
        AppSetting::putString(AppSetting::KEY_ARTISAN_BROWSE_CARD_PROMO_LINE_2, 'Earn when you book');
        AppSetting::putString(AppSetting::KEY_ARTISAN_BROWSE_CARD_PROMO_LINE_3, 'One tap to switch');

        $this->getJson('/api/v1/app/marketing')
            ->assertOk()
            ->assertJsonPath('data.artisan_browse_card.section_header', 'Explore other services')
            ->assertJsonPath('data.artisan_browse_card.headlines', ['Custom headline A', 'Custom headline B'])
            ->assertJsonPath('data.artisan_browse_card.headline_rotate_seconds', 7200)
            ->assertJsonPath('data.artisan_browse_card.promo_line_2', 'Earn when you book')
            ->assertJsonPath('data.artisan_browse_card.promo_line_3', 'One tap to switch');
    }
}
