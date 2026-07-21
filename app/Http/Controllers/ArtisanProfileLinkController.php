<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

final class ArtisanProfileLinkController extends Controller
{
    public function show(string $username): View
    {
        $slug = $this->normalizeUsername($username);

        return view('marketing.artisan-profile-link', [
            'username' => $slug,
            'customSchemes' => config('deeplink.custom_schemes', []),
            'playStoreUrl' => (string) config('deeplink.play_store_url'),
            'appStoreUrl' => (string) config('deeplink.app_store_url'),
        ]);
    }

    public function appleAppSiteAssociation(): JsonResponse
    {
        $teamId = trim((string) config('deeplink.ios_team_id'));
        $appIds = config('deeplink.ios_app_ids', []);
        $hosts = config('deeplink.hosts', []);

        if ($teamId === '' || $appIds === []) {
            return response()->json(['applinks' => ['apps' => [], 'details' => []]]);
        }

        $details = [];
        $paths = config('deeplink.ios_universal_link_paths', ['/artisan/*']);
        foreach ($appIds as $bundleId) {
            $details[] = [
                'appID' => $teamId.'.'.$bundleId,
                'paths' => $paths,
            ];
        }

        return response()->json([
            'applinks' => [
                'apps' => [],
                'details' => $details,
            ],
            'webcredentials' => [
                'apps' => array_map(fn (string $id): string => $teamId.'.'.$id, $appIds),
            ],
        ])->header('Content-Type', 'application/json');
    }

    public function androidAssetLinks(): JsonResponse
    {
        $packages = config('deeplink.android_packages', []);
        $fingerprints = config('deeplink.android_sha256_cert_fingerprints', []);

        if ($packages === [] || $fingerprints === []) {
            return response()->json([]);
        }

        $statements = [];
        foreach ($packages as $package) {
            $statements[] = [
                'relation' => ['delegate_permission/common.handle_all_urls'],
                'target' => [
                    'namespace' => 'android_app',
                    'package_name' => $package,
                    'sha256_cert_fingerprints' => $fingerprints,
                ],
            ];
        }

        return response()->json($statements);
    }

    private function normalizeUsername(string $username): string
    {
        return strtolower(trim($username));
    }
}
