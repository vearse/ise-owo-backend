<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Mobile\MobileAppVersionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AppVersionController extends Controller
{
    public function __invoke(Request $request, MobileAppVersionService $versionService): JsonResponse
    {
        $clientVersion = $request->header('X-Ise-App-Version')
            ?? $request->query('version');

        return response()->json([
            'data' => $versionService->policyForClient(is_string($clientVersion) ? $clientVersion : null),
        ]);
    }
}
