<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Tests\TestCase;

final class AppMarketingApiTest extends TestCase
{
    public function test_returns_explainer_video_urls_from_config(): void
    {
        Config::set('marketing.customer_explainer_video_url', 'https://youtu.be/q_mGJMULnzc?si=test');
        Config::set('marketing.artisan_explainer_video_url', 'https://youtu.be/q_mGJMULnzc?si=test');

        $this->getJson('/api/v1/app/marketing')
            ->assertOk()
            ->assertJsonPath('data.customer_explainer_video_url', 'https://youtu.be/q_mGJMULnzc?si=test')
            ->assertJsonPath('data.artisan_explainer_video_url', 'https://youtu.be/q_mGJMULnzc?si=test');
    }
}
