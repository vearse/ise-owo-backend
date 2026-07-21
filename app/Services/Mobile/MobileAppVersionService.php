<?php

declare(strict_types=1);

namespace App\Services\Mobile;

use App\Models\AppSetting;
use App\Support\SemverCompare;

final class MobileAppVersionService
{
    public function latestVersion(): string
    {
        $fromSetting = trim(AppSetting::getString(AppSetting::KEY_MOBILE_LATEST_VERSION, ''));

        if ($fromSetting !== '') {
            return $fromSetting;
        }

        return trim((string) config('mobile_app.latest_version', '1.0.0'));
    }

    public function requireLatest(): bool
    {
        return AppSetting::getBool(
            AppSetting::KEY_MOBILE_REQUIRE_LATEST,
            (bool) config('mobile_app.require_latest', false),
        );
    }

    /**
     * @return array{
     *     latest_version: string,
     *     require_latest: bool,
     *     update_required: bool,
     *     ios_store_url: string,
     *     android_store_url: string,
     * }
     */
    public function policyForClient(?string $clientVersion): array
    {
        $latest = $this->latestVersion();
        $requireLatest = $this->requireLatest();
        $client = trim((string) $clientVersion);
        $updateRequired = $requireLatest
            && $client !== ''
            && SemverCompare::compare($client, $latest) < 0;

        return [
            'latest_version' => $latest,
            'require_latest' => $requireLatest,
            'update_required' => $updateRequired,
            'ios_store_url' => (string) config('marketing.app_store_url', ''),
            'android_store_url' => (string) config('marketing.play_store_url', ''),
        ];
    }
}
