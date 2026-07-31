<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Services\Analytics\PostHogWebConfig;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $adminUser = $request->user('admin');
        $adminShare = null;

        if ($adminUser instanceof Admin) {
            $adminShare = [
                'id' => $adminUser->id,
                'name' => $adminUser->name,
                'email' => $adminUser->email,
                'role' => $adminUser->primaryRoleName(),
                'permissions' => $adminUser->permissionNamesList(),
            ];
        }

        $shared = [
            ...parent::share($request),
            'auth' => [
                'admin' => $adminShare,
            ],
            'adminSession' => [
                'idle_minutes' => (int) config('admin.idle_minutes', 30),
                'idle_warning_minutes' => (int) config('admin.idle_warning_minutes', 2),
                'dashboard_refresh_seconds' => (int) config('admin.dashboard_refresh_seconds', 180),
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'marketing' => [
                'contact_email' => config('marketing.contact_email'),
                'contact_phone' => config('marketing.contact_phone'),
                'contact_whatsapp_url' => config('marketing.contact_whatsapp_url'),
                'contact_address' => config('marketing.contact_address'),
                'whatsapp_group_url' => config('marketing.whatsapp_group_url'),
                'app_store_url' => config('marketing.app_store_url'),
                'play_store_url' => config('marketing.play_store_url'),
                'customer_explainer_video_url' => config('marketing.customer_explainer_video_url'),
                'artisan_explainer_video_url' => config('marketing.artisan_explainer_video_url'),
            ],
        ];

        $posthog = app(PostHogWebConfig::class)->sharedForRequest($request);
        if ($posthog !== null) {
            $shared['posthog'] = $posthog;
        }

        return $shared;
    }
}
