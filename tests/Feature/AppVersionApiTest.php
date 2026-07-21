<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AppSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

final class AppVersionApiTest extends TestCase
{
    use RefreshDatabase;
    public function test_returns_version_policy_from_config(): void
    {
        Config::set('mobile_app.latest_version', '2.0.0');
        Config::set('mobile_app.require_latest', true);
        Config::set('marketing.app_store_url', 'https://apps.apple.com/app/id123');
        Config::set('marketing.play_store_url', 'https://play.google.com/store/apps/details?id=com.test');

        $this->getJson('/api/v1/app/version', ['X-Ise-App-Version' => '1.5.0'])
            ->assertOk()
            ->assertJsonPath('data.latest_version', '2.0.0')
            ->assertJsonPath('data.require_latest', true)
            ->assertJsonPath('data.update_required', true)
            ->assertJsonPath('data.ios_store_url', 'https://apps.apple.com/app/id123')
            ->assertJsonPath('data.android_store_url', 'https://play.google.com/store/apps/details?id=com.test');
    }

    public function test_update_not_required_when_client_is_current(): void
    {
        Config::set('mobile_app.latest_version', '1.2.0');
        Config::set('mobile_app.require_latest', true);

        $this->getJson('/api/v1/app/version', ['X-Ise-App-Version' => '1.2.0'])
            ->assertOk()
            ->assertJsonPath('data.update_required', false);
    }

    public function test_update_not_required_when_flag_is_off(): void
    {
        Config::set('mobile_app.latest_version', '9.0.0');
        Config::set('mobile_app.require_latest', false);

        $this->getJson('/api/v1/app/version', ['X-Ise-App-Version' => '1.0.0'])
            ->assertOk()
            ->assertJsonPath('data.update_required', false);
    }

    public function test_admin_setting_overrides_env_latest_version(): void
    {
        Config::set('mobile_app.latest_version', '1.0.0');
        Config::set('mobile_app.require_latest', true);

        AppSetting::putString(AppSetting::KEY_MOBILE_LATEST_VERSION, '3.1.0');

        $this->getJson('/api/v1/app/version', ['X-Ise-App-Version' => '3.0.0'])
            ->assertOk()
            ->assertJsonPath('data.latest_version', '3.1.0')
            ->assertJsonPath('data.update_required', true);
    }
}
