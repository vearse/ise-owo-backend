<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use Illuminate\Http\Request;

/** Browser PostHog config for the public marketing site only (not admin). */
final class PostHogWebConfig
{
    /**
     * @return array{enabled: bool, api_key: string|null, host: string, app_env: string}|null
     */
    public function sharedForRequest(Request $request): ?array
    {
        if ($this->isAdminRequest($request)) {
            return null;
        }

        $key = trim((string) config('posthog.key'));
        $disabledEnv = app()->environment(['staging', 'local']);

        return [
            'enabled' => ! $disabledEnv && $key !== '',
            'api_key' => $key !== '' ? $key : null,
            'host' => (string) config('posthog.host'),
            'app_env' => (string) config('app.env'),
        ];
    }

    private function isAdminRequest(Request $request): bool
    {
        return $request->is('admin', 'admin/*');
    }
}
